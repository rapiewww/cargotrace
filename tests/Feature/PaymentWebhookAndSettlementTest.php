<?php

use App\Models\Carrier;
use App\Models\FreightQuote;
use App\Models\Invoice;
use App\Models\Location;
use App\Models\PaymentTransaction;
use App\Models\Shipment;
use App\Models\User;
use App\Services\FreightQuotationService;
use App\Services\InvoiceService;
use App\Services\PaymentGatewayService;
use App\Support\Awb;
use App\Support\Iso6346;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function createWebhookTestShipment(User $customer, string $mode): Shipment
{
    $origin = $mode === 'AIR'
        ? Location::where('iata_code', 'KNO')->firstOrFail()
        : Location::where('unlocode', 'IDBLW')->firstOrFail();
    $destination = $mode === 'AIR'
        ? Location::where('iata_code', 'JFK')->firstOrFail()
        : Location::where('unlocode', 'SGSIN')->firstOrFail();
    $carrier = Carrier::where('mode', $mode)->firstOrFail();
    $trackingNumber = 'CTG-'.$mode.'-2026-99880';

    return Shipment::create([
        'tracking_number' => $trackingNumber,
        'transport_mode' => $mode,
        'customer_id' => $customer->id,
        'carrier_id' => $carrier->id,
        'origin_location_id' => $origin->id,
        'destination_location_id' => $destination->id,
        'current_location_id' => $origin->id,
        'cargo_type' => $mode === 'AIR' ? 'AIR_FREIGHT' : 'FCL',
        'container_number' => $mode === 'SEA' ? Iso6346::generate('MSK', 998800) : null,
        'awb_number' => $mode === 'AIR' ? Awb::generate('126', 9988001) : null,
        'total_weight_kg' => 1200,
        'total_volume_cbm' => 4,
        'declared_value' => 50000,
        'currency_code' => $mode === 'AIR' ? 'IDR' : 'USD',
        'shipping_cost' => $mode === 'AIR' ? 4200000 : 1850,
        'status' => 'CREATED',
        'expected_departure_at' => now()->addDays(2),
        'expected_arrival_at' => now()->addDays(7),
        'estimated_arrival_at' => now()->addDays(7),
    ]);
}

test('approving a quote through the API does not issue an invoice or create a shipment', function () {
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

    $approvedQuote = FreightQuote::find($quoteId);
    expect($approvedQuote->status)->toBe(FreightQuote::STATUS_APPROVED)
        ->and($approvedQuote->invoice)->toBeNull()
        ->and(Invoice::where('freight_quote_id', $quoteId)->exists())->toBeFalse()
        ->and(Shipment::where('reference_number', $approvedQuote->quote_number)->exists())->toBeFalse();

    $approveRes->assertJsonPath('quote.status', FreightQuote::STATUS_APPROVED)
        ->assertJsonPath('invoice', null);
});

test('stripe checkout and signed webhook settle a shipment invoice idempotently', function () {
    $customer = User::where('email', 'customer4@cargotrace.test')->firstOrFail();
    $operator = User::where('role', 'operator')->firstOrFail();
    $shipment = createWebhookTestShipment($customer, 'SEA');
    $invoice = app(InvoiceService::class)->issueForShipment($shipment, $operator, ['currency_code' => 'USD']);

    Config::set('services.stripe.secret_key', 'sk_test_fake_12345');
    Config::set('services.stripe.webhook_secret', 'whsec_test_secret_12345');
    Http::fake([
        'https://api.stripe.com/v1/checkout/sessions' => Http::response([
            'id' => 'cs_test_live_98765',
            'url' => 'https://checkout.stripe.com/c/pay/cs_test_live_98765',
        ], 200),
    ]);

    $checkout = $this->actingAs($customer, 'sanctum')->postJson("/api/invoices/{$invoice->id}/checkout", [
        'gateway' => 'STRIPE',
    ]);
    $checkout->assertCreated()
        ->assertJsonPath('data.gateway_mode', PaymentTransaction::MODE_LIVE_SANDBOX_API)
        ->assertJsonPath('data.settlement_currency', 'USD');
    $txRef = $checkout->json('data.transaction_reference');
    $shipmentCount = Shipment::count();

    $webhookBody = json_encode([
        'id' => 'evt_stripe_1001',
        'type' => 'checkout.session.completed',
        'data' => ['object' => [
            'id' => 'cs_test_live_98765',
            'payment_intent' => 'pi_test_990011',
            'payment_status' => 'paid',
            'metadata' => ['transaction_reference' => $txRef],
        ]],
    ]);

    $this->postJson('/api/webhooks/stripe', json_decode($webhookBody, true), [
        'Stripe-Signature' => 't='.time().',v1=invalid_signature_hex',
    ])->assertUnauthorized();

    $timestamp = time();
    $signature = "t={$timestamp},v1=".hash_hmac('sha256', "{$timestamp}.{$webhookBody}", 'whsec_test_secret_12345');
    $payload = fn () => $this->call('POST', '/api/webhooks/stripe', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_STRIPE_SIGNATURE' => $signature,
    ], $webhookBody)->assertOk()->assertJsonPath('invoice_status', Invoice::STATUS_PAID);

    $payload();
    $invoice->refresh();
    expect($invoice->receipt_number)->not->toBeNull()
        ->and($invoice->shipment_id)->toBe($shipment->id)
        ->and($shipment->fresh()->status)->toBe('BOOKED')
        ->and(Iso6346::isValid($shipment->fresh()->container_number))->toBeTrue();

    $payload();
    expect(Shipment::count())->toBe($shipmentCount);
});

test('midtrans signed webhook settles an existing AIR shipment invoice', function () {
    $customer = User::where('email', 'customer@cargotrace.test')->firstOrFail();
    $operator = User::where('role', 'operator')->firstOrFail();
    $shipment = createWebhookTestShipment($customer, 'AIR');
    $invoice = app(InvoiceService::class)->issueForShipment($shipment, $operator, ['currency_code' => 'IDR']);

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
    $payload = [
        'order_id' => $tx->transaction_reference,
        'status_code' => '200',
        'gross_amount' => $gross,
        'transaction_status' => 'settlement',
        'transaction_id' => 'mid-tx-778899',
        'payment_type' => 'qris',
        'signature_key' => hash('sha512', $tx->transaction_reference.'200'.$gross.'SB-Mid-server-TESTKEY123'),
    ];

    $this->postJson('/api/webhooks/midtrans', [...$payload, 'signature_key' => 'tampered-hash'])->assertUnauthorized();
    $this->postJson('/api/webhooks/midtrans', $payload)->assertOk()
        ->assertJsonPath('invoice_status', Invoice::STATUS_PAID);

    expect($invoice->fresh()->paid_gateway)->toBe(PaymentTransaction::GATEWAY_MIDTRANS)
        ->and($invoice->fresh()->shipment_id)->toBe($shipment->id)
        ->and($shipment->fresh()->status)->toBe('BOOKED')
        ->and(Awb::isValid($shipment->fresh()->awb_number))->toBeTrue();
});

test('settling a legacy quote-linked invoice does not create a shipment', function () {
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

    $approvedQuote = app(FreightQuotationService::class)->approveQuote($quote, $operator, [
        'carrier_id' => $airCarrier->id,
        'incoterms' => 'CIP',
    ]);
    $invoice = app(InvoiceService::class)->issueFromQuote($approvedQuote, $operator);

    expect(fn () => app(PaymentGatewayService::class)->initiateCheckout(
        $invoice,
        $customer,
        PaymentTransaction::GATEWAY_MIDTRANS
    ))->toThrow(ValidationException::class);

    $this->actingAs($customer)->post(route('invoices.checkout', $invoice), [
        'gateway' => 'MIDTRANS',
    ])->assertSessionHasErrors('invoice');

    expect(Shipment::where('reference_number', $quote->quote_number)->exists())->toBeFalse()
        ->and($quote->fresh()->status)->toBe(FreightQuote::STATUS_APPROVED);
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
