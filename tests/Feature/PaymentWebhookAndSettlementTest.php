<?php

use App\Models\Carrier;
use App\Models\FreightQuote;
use App\Models\Invoice;
use App\Models\Location;
use App\Models\PaymentTransaction;
use App\Models\Shipment;
use App\Models\User;
use App\Services\FreightQuotationService;
use App\Services\PaymentGatewayService;
use App\Support\Awb;
use App\Support\Iso6346;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

test('stripe checkout and signed webhook settle quote invoice idempotently and provision BOOKED SEA shipment', function () {
    $customer = User::where('email', 'customer4@cargotrace.test')->first();
    $operator = User::where('role', 'operator')->first();
    $belawan = Location::where('unlocode', 'IDBLW')->first();
    $rotterdam = Location::where('unlocode', 'NLRTM')->first();

    // Submit & approve a SEA quote in USD
    $quoteRes = $this->actingAs($customer, 'sanctum')->postJson('/api/quotes', [
        'transport_mode' => 'SEA',
        'origin_location_id' => $belawan->id,
        'destination_location_id' => $rotterdam->id,
        'cargo_type' => 'FCL',
        'commodity_description' => 'Sumatra Cassia Cinnamon Quills',
        'hs_code' => '0906.11',
        'packaging' => '50kg Cartons',
        'quantity' => 160,
        'total_weight_kg' => 8000,
        'total_volume_cbm' => 20,
        'declared_value' => 55000,
        'currency_code' => 'USD',
        'incoterms' => 'CIF',
        'desired_departure_date' => now()->addDays(6)->toDateString(),
    ]);
    $quoteRes->assertCreated();
    $quoteId = $quoteRes->json('data.id');

    $seaCarrier = Carrier::where('mode', 'SEA')->first();
    $approveRes = $this->actingAs($operator, 'sanctum')->postJson("/api/quotes/{$quoteId}/approve", [
        'carrier_id' => $seaCarrier->id,
        'incoterms' => 'CIF',
    ]);
    $approveRes->assertOk();
    $invoiceId = $approveRes->json('invoice.id');

    // Test LIVE_SANDBOX_API Stripe Checkout session initiation via Http::fake()
    Config::set('services.stripe.secret_key', 'sk_test_fake_12345');
    Config::set('services.stripe.webhook_secret', 'whsec_test_secret_12345');
    Http::fake([
        'https://api.stripe.com/v1/checkout/sessions' => Http::response([
            'id' => 'cs_test_live_98765',
            'url' => 'https://checkout.stripe.com/c/pay/cs_test_live_98765',
        ], 200),
    ]);

    $checkoutRes = $this->actingAs($customer, 'sanctum')->postJson("/api/invoices/{$invoiceId}/checkout", [
        'gateway' => 'STRIPE',
    ]);
    $checkoutRes->assertCreated()
        ->assertJsonPath('data.gateway_mode', PaymentTransaction::MODE_LIVE_SANDBOX_API)
        ->assertJsonPath('data.settlement_currency', 'USD');

    $txRef = $checkoutRes->json('data.transaction_reference');
    $shipmentCountBefore = Shipment::count();

    $webhookBody = json_encode([
        'id' => 'evt_stripe_1001',
        'type' => 'checkout.session.completed',
        'data' => [
            'object' => [
                'id' => 'cs_test_live_98765',
                'payment_intent' => 'pi_test_990011',
                'payment_status' => 'paid',
                'metadata' => [
                    'transaction_reference' => $txRef,
                ],
            ],
        ],
    ]);

    // Invalid signature must be rejected with 401
    $this->postJson('/api/webhooks/stripe', json_decode($webhookBody, true), [
        'Stripe-Signature' => 't='.time().',v1=invalid_signature_hex',
    ])->assertStatus(401);

    $ts = time();
    $validSig = "t={$ts},v1=".hash_hmac('sha256', "{$ts}.{$webhookBody}", 'whsec_test_secret_12345');

    // Valid signature settles invoice & creates 1 BOOKED SEA shipment
    $this->call('POST', '/api/webhooks/stripe', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_STRIPE_SIGNATURE' => $validSig,
    ], $webhookBody)->assertOk()
        ->assertJsonPath('invoice_status', Invoice::STATUS_PAID);

    $invoice = Invoice::find($invoiceId);
    $quote = FreightQuote::find($quoteId);
    $shipment = Shipment::find($invoice->shipment_id);

    expect(Shipment::count())->toBe($shipmentCountBefore + 1)
        ->and($invoice->status)->toBe(Invoice::STATUS_PAID)
        ->and($invoice->receipt_number)->not->toBeNull()
        ->and($quote->status)->toBe(FreightQuote::STATUS_CONVERTED)
        ->and($shipment)->not->toBeNull()
        ->and($shipment->status)->toBe('BOOKED')
        ->and(Iso6346::isValid((string) $shipment->container_number))->toBeTrue();

    // Replaying identical webhook is idempotent (no duplicate shipment)
    $this->call('POST', '/api/webhooks/stripe', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_STRIPE_SIGNATURE' => $validSig,
    ], $webhookBody)->assertOk()
        ->assertJsonPath('invoice_status', Invoice::STATUS_PAID);

    expect(Shipment::count())->toBe($shipmentCountBefore + 1);
});

test('midtrans checkout and SHA-512 signed webhook settle IDR invoice and provision BOOKED AIR shipment with mod-7 AWB', function () {
    $customer = User::where('email', 'customer@cargotrace.test')->first();
    $operator = User::where('role', 'operator')->first();
    $kno = Location::where('iata_code', 'KNO')->first();
    $jfk = Location::where('iata_code', 'JFK')->first();
    $airCarrier = Carrier::where('mode', 'AIR')->first();

    // Use existing seeded SUBMITTED AIR quote QT-2026-10422 or create a fresh AIR quote for customer@cargotrace.test
    $quote = app(FreightQuotationService::class)->submitQuote($customer, [
        'transport_mode' => 'AIR',
        'origin_location_id' => $kno->id,
        'destination_location_id' => $jfk->id,
        'cargo_type' => 'AIR_FREIGHT',
        'commodity_description' => 'Aceh Clove Leaf Essential Oil',
        'hs_code' => '3301.29',
        'packaging' => 'Epoxy Steel Drums',
        'quantity' => 4,
        'is_hazardous' => true,
        'total_weight_kg' => 840,
        'total_volume_cbm' => 2.1,
        'declared_value' => 420000000,
        'currency_code' => 'IDR',
        'incoterms' => 'CIP',
        'desired_departure_date' => now()->addDays(4)->toDateString(),
    ]);

    $invoice = app(FreightQuotationService::class)->approveQuote($quote, $operator, [
        'carrier_id' => $airCarrier->id,
        'incoterms' => 'CIP',
    ]);

    Config::set('services.midtrans.server_key', 'SB-Mid-server-TESTKEY123');
    Http::fake([
        'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
            'token' => 'snap_token_live_456',
            'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap_token_live_456',
        ], 201),
    ]);

    $tx = app(PaymentGatewayService::class)->initiateCheckout($invoice, $customer, PaymentTransaction::GATEWAY_MIDTRANS);
    expect($tx->gateway_mode)->toBe(PaymentTransaction::MODE_LIVE_SANDBOX_API)
        ->and($tx->settlement_currency)->toBe('IDR');

    $gross = (string) ((int) round((float) $tx->settlement_amount));
    $shipmentCountBefore = Shipment::count();

    // Invalid Midtrans signature rejected with 401
    $this->postJson('/api/webhooks/midtrans', [
        'order_id' => $tx->transaction_reference,
        'status_code' => '200',
        'gross_amount' => $gross,
        'transaction_status' => 'settlement',
        'signature_key' => 'tampered-hash',
    ])->assertStatus(401);

    $validSig = hash('sha512', $tx->transaction_reference.'200'.$gross.'SB-Mid-server-TESTKEY123');

    $this->postJson('/api/webhooks/midtrans', [
        'order_id' => $tx->transaction_reference,
        'status_code' => '200',
        'gross_amount' => $gross,
        'transaction_status' => 'settlement',
        'transaction_id' => 'mid-tx-778899',
        'payment_type' => 'qris',
        'signature_key' => $validSig,
    ])->assertOk()
        ->assertJsonPath('invoice_status', Invoice::STATUS_PAID);

    $invoice->refresh();
    $shipment = Shipment::find($invoice->shipment_id);

    expect(Shipment::count())->toBe($shipmentCountBefore + 1)
        ->and($invoice->paid_gateway)->toBe(PaymentTransaction::GATEWAY_MIDTRANS)
        ->and($shipment)->not->toBeNull()
        ->and($shipment->status)->toBe('BOOKED')
        ->and($shipment->transport_mode)->toBe('AIR')
        ->and(Awb::isValid($shipment->awb_number))->toBeTrue();
});

test('local sandbox checkout completes payment and settles seeded ISSUED invoice', function () {
    $customer = User::where('email', 'customer@cargotrace.test')->first();
    $issuedInvoice = Invoice::where('customer_id', $customer->id)
        ->where('status', Invoice::STATUS_ISSUED)
        ->firstOrFail();

    Config::set('services.midtrans.server_key', '');
    Config::set('services.stripe.secret_key', '');

    $checkoutRes = $this->actingAs($customer)->post(route('invoices.checkout', $issuedInvoice), [
        'gateway' => 'MIDTRANS',
    ]);

    $tx = PaymentTransaction::where('invoice_id', $issuedInvoice->id)->latest('id')->first();
    expect($tx)->not->toBeNull()
        ->and($tx->gateway_mode)->toBe(PaymentTransaction::MODE_LOCAL_SANDBOX);
    $checkoutRes->assertRedirect(route('payments.sandbox', $tx));

    $this->actingAs($customer)->get(route('payments.sandbox', $tx))
        ->assertOk()
        ->assertSee($tx->transaction_reference);

    $this->actingAs($customer)->post(route('payments.sandbox.complete', $tx), [
        'outcome' => 'succeed',
        'payment_method_type' => 'bca_va',
    ])->assertRedirect(route('invoices.show', $issuedInvoice));

    $issuedInvoice->refresh();
    expect($issuedInvoice->status)->toBe(Invoice::STATUS_PAID)
        ->and($issuedInvoice->paid_gateway)->toBe(PaymentTransaction::GATEWAY_MIDTRANS)
        ->and($issuedInvoice->receipt_number)->not->toBeNull();
});
