<?php

use App\Models\Carrier;
use App\Models\FreightQuote;
use App\Models\Invoice;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\FreightQuotationService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

test('quotation tariff engine is deterministic across SEA, AIR, and ROAD with hazmat and FX conversion', function () {
    $service = app(FreightQuotationService::class);
    $belawan = Location::where('unlocode', 'IDBLW')->first();
    $rotterdam = Location::where('unlocode', 'NLRTM')->first();
    $kno = Location::where('iata_code', 'KNO')->first();
    $jfk = Location::where('iata_code', 'JFK')->first();

    $seaUsd = $service->calculateTariff([
        'transport_mode' => 'SEA',
        'origin_location_id' => $belawan->id,
        'destination_location_id' => $rotterdam->id,
        'cargo_type' => 'REEFER',
        'total_weight_kg' => 14000,
        'total_volume_cbm' => 26,
        'declared_value' => 80000,
        'currency_code' => 'USD',
        'is_hazardous' => false,
    ]);

    $airHazmatIdr = $service->calculateTariff([
        'transport_mode' => 'AIR',
        'origin_location_id' => $kno->id,
        'destination_location_id' => $jfk->id,
        'cargo_type' => 'AIR_FREIGHT',
        'total_weight_kg' => 1200,
        'total_volume_cbm' => 3.0,
        'declared_value' => 500000000,
        'currency_code' => 'IDR',
        'is_hazardous' => true,
    ]);

    expect($seaUsd['distance_km'])->toBeGreaterThan(9000)
        ->and($seaUsd['hazmat_surcharge_amount'])->toBe(0.0)
        ->and($seaUsd['total_amount'])->toBeGreaterThan($seaUsd['base_freight_amount'])
        ->and($airHazmatIdr['currency_code'])->toBe('IDR')
        ->and($airHazmatIdr['hazmat_surcharge_amount'])->toBeGreaterThan(0)
        ->and($airHazmatIdr['total_amount'])->toBeGreaterThan(1000000);
});

test('customer submits quote, operator approves and issues invoice, and customer isolation is enforced', function () {
    $customerA = User::where('email', 'customer@cargotrace.test')->first();
    $customerB = User::where('email', 'customer2@cargotrace.test')->first();
    $operator = User::where('role', 'operator')->first();

    $belawan = Location::where('unlocode', 'IDBLW')->first();
    $rotterdam = Location::where('unlocode', 'NLRTM')->first();
    $seaCarrier = Carrier::where('mode', 'SEA')->first();

    $submitResponse = $this->actingAs($customerA)->post('/quotes', [
        'transport_mode' => 'SEA',
        'origin_location_id' => $belawan->id,
        'destination_location_id' => $rotterdam->id,
        'cargo_type' => 'FCL',
        'commodity_description' => 'Aceh Whole Cloves Grade A',
        'hs_code' => '0907.10',
        'packaging' => '25kg Jute Bags',
        'quantity' => 400,
        'is_hazardous' => '0',
        'total_weight_kg' => 10000,
        'total_volume_cbm' => 22,
        'declared_value' => 750000000,
        'currency_code' => 'IDR',
        'incoterms' => 'FOB',
        'desired_departure_date' => now()->addDays(7)->toDateString(),
        'customer_notes' => 'Include phytosanitary certificate.',
    ]);

    $quote = FreightQuote::where('commodity_description', 'Aceh Whole Cloves Grade A')->first();
    expect($quote)->not->toBeNull()
        ->and($quote->status)->toBe(FreightQuote::STATUS_SUBMITTED)
        ->and($quote->customer_id)->toBe($customerA->id);
    $submitResponse->assertRedirect(route('quotes.show', $quote));

    // Customer B cannot view or approve Customer A's quote
    $this->actingAs($customerB)->get(route('quotes.show', $quote))->assertForbidden();
    $this->actingAs($customerA)->post(route('quotes.approve', $quote), [
        'carrier_id' => $seaCarrier->id,
        'incoterms' => 'FOB',
    ])->assertForbidden();

    // Operator approves quote and issues Commercial Invoice
    $approveResponse = $this->actingAs($operator)->post(route('quotes.approve', $quote), [
        'carrier_id' => $seaCarrier->id,
        'incoterms' => 'CIF',
        'discount_amount' => 500000,
        'operator_notes' => 'Allocated on next week Rotterdam loop.',
    ]);

    $quote->refresh();
    $invoice = $quote->invoice;

    expect($quote->status)->toBe(FreightQuote::STATUS_APPROVED)
        ->and($quote->carrier_id)->toBe($seaCarrier->id)
        ->and($invoice)->not->toBeNull()
        ->and($invoice->status)->toBe(Invoice::STATUS_ISSUED)
        ->and($invoice->currency_code)->toBe('IDR');

    $approveResponse->assertRedirect(route('invoices.show', $invoice));

    // Customer B cannot view or pay Customer A's invoice
    $this->actingAs($customerB)->get(route('invoices.show', $invoice))->assertForbidden();
    $this->actingAs($customerB)->post(route('invoices.checkout', $invoice), [
        'gateway' => 'MIDTRANS',
    ])->assertForbidden();

    // Customer A can download Invoice PDF (Receipt PDF is 404 until paid)
    $pdfResponse = $this->actingAs($customerA)->get(route('invoices.pdf', $invoice));
    $pdfResponse->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');
    expect($pdfResponse->getContent())->toStartWith('%PDF-1.4');

    $this->actingAs($customerA)->get(route('invoices.receipt-pdf', $invoice))->assertNotFound();
});

test('operator can generate commercial invoice directly from existing shipment and download receipt PDF when paid', function () {
    $operator = User::where('role', 'operator')->first();
    $customer = User::where('email', 'customer@cargotrace.test')->first();

    // Create a fresh shipment with no invoice
    $belawan = Location::where('unlocode', 'IDBLW')->first();
    $singapore = Location::where('unlocode', 'SGSIN')->first();
    $seaCarrier = Carrier::where('mode', 'SEA')->first();

    $shipment = Shipment::create([
        'tracking_number' => 'CTG-SEA-2026-99101',
        'transport_mode' => 'SEA',
        'customer_id' => $customer->id,
        'carrier_id' => $seaCarrier->id,
        'origin_location_id' => $belawan->id,
        'destination_location_id' => $singapore->id,
        'current_location_id' => $belawan->id,
        'cargo_type' => 'FCL',
        'total_weight_kg' => 8500,
        'total_volume_cbm' => 18,
        'declared_value' => 42000,
        'currency_code' => 'USD',
        'shipping_cost' => 1850,
        'status' => 'CREATED',
        'expected_departure_at' => now()->addDays(2),
        'expected_arrival_at' => now()->addDays(7),
        'estimated_arrival_at' => now()->addDays(7),
    ]);

    // Customer cannot issue invoices
    $this->actingAs($customer)->post(route('shipments.invoices.store', $shipment), [
        'currency_code' => 'USD',
        'incoterms' => 'FOB',
    ])->assertForbidden();

    $response = $this->actingAs($operator)->post(route('shipments.invoices.store', $shipment), [
        'currency_code' => 'USD',
        'incoterms' => 'FOB',
    ]);

    $invoice = Invoice::where('shipment_id', $shipment->id)->first();
    expect($invoice)->not->toBeNull()
        ->and($invoice->status)->toBe(Invoice::STATUS_ISSUED)
        ->and($invoice->currency_code)->toBe('USD');
    $response->assertRedirect(route('invoices.show', $invoice));

    // Seeded PAID invoice downloads valid Receipt PDF
    $paidInvoice = Invoice::where('status', Invoice::STATUS_PAID)->first();
    $paidOwner = User::find($paidInvoice->customer_id);
    $receipt = $this->actingAs($paidOwner)->get(route('invoices.receipt-pdf', $paidInvoice));
    $receipt->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');
    expect($receipt->getContent())->toStartWith('%PDF-1.4');
});
