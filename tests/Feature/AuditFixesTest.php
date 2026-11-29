<?php

use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

test('shipment create and edit pages render pushed scripts including updateModeUI and addItemRow', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $shipment = Shipment::firstOrFail();

    $createResponse = $this->actingAs($admin)->get(route('shipments.create'));
    $createResponse->assertOk()
        ->assertSee('function updateModeUI()', false)
        ->assertSee('function addItemRow()', false)
        ->assertSee('const carriersData =', false)
        ->assertSee('const locationsData =', false);

    $editResponse = $this->actingAs($admin)->get(route('shipments.edit', $shipment));
    $editResponse->assertOk()
        ->assertSee('function updateModeUI()', false)
        ->assertSee('const carriersData =', false)
        ->assertSee('const locationsData =', false);
});

test('admin can create SEA, AIR, and ROAD shipments with multiple item rows via web form', function () {
    Http::fake();

    $admin = User::where('role', 'admin')->firstOrFail();
    $customer = User::where('role', 'customer')->firstOrFail();

    // SEA shipment with 2 items
    $seaCarrier = Carrier::where('mode', 'SEA')->where('is_active', true)->firstOrFail();
    $seaPorts = Location::where('type', 'PORT')->take(2)->get();

    $seaRes = $this->actingAs($admin)->post(route('shipments.store'), [
        'transport_mode' => 'SEA',
        'container_number' => 'MSKU 123456 5',
        'bill_of_lading_number' => 'BL-TEST-2026-01',
        'carrier_id' => $seaCarrier->id,
        'customer_id' => $customer->id,
        'origin_location_id' => $seaPorts[0]->id,
        'destination_location_id' => $seaPorts[1]->id,
        'cargo_type' => 'SPICES_BULK',
        'declared_value' => 45000,
        'currency_code' => 'USD',
        'shipping_cost' => 2800,
        'expected_departure_at' => now()->addDay()->format('Y-m-d\TH:i'),
        'expected_arrival_at' => now()->addDays(12)->format('Y-m-d\TH:i'),
        'items' => [
            ['description' => 'Aceh Nutmeg Oil', 'sku' => '3301.29', 'quantity' => 5, 'weight_kg' => 500, 'volume_cbm' => 2.2],
            ['description' => 'Lampung Black Pepper', 'sku' => '0904.11', 'quantity' => 12, 'weight_kg' => 1200, 'volume_cbm' => 4.8],
        ],
    ]);

    $seaRes->assertRedirect()->assertSessionHas('success');
    $seaShipment = Shipment::where('bill_of_lading_number', 'BL-TEST-2026-01')->firstOrFail();
    expect($seaShipment->transport_mode)->toBe('SEA')
        ->and($seaShipment->items()->count())->toBe(2);

    // AIR shipment
    $airCarrier = Carrier::where('mode', 'AIR')->where('is_active', true)->firstOrFail();
    $airports = Location::where('type', 'AIRPORT')->take(2)->get();

    $airRes = $this->actingAs($admin)->post(route('shipments.store'), [
        'transport_mode' => 'AIR',
        'awb_number' => '126-12345675',
        'carrier_id' => $airCarrier->id,
        'customer_id' => $customer->id,
        'origin_location_id' => $airports[0]->id,
        'destination_location_id' => $airports[1]->id,
        'cargo_type' => 'ESSENTIAL_OILS',
        'declared_value' => 22000,
        'currency_code' => 'EUR',
        'shipping_cost' => 1900,
        'expected_departure_at' => now()->addDay()->format('Y-m-d\TH:i'),
        'expected_arrival_at' => now()->addDays(3)->format('Y-m-d\TH:i'),
        'items' => [
            ['description' => 'Java Citronella Essential Oil', 'sku' => '3301.29', 'quantity' => 4, 'weight_kg' => 120, 'volume_cbm' => 0.8],
        ],
    ]);

    $airRes->assertRedirect()->assertSessionHas('success');
    $this->assertDatabaseHas('shipments', [
        'transport_mode' => 'AIR',
        'awb_number' => '126-12345675',
    ]);

    // ROAD shipment
    $roadCarrier = Carrier::where('mode', 'ROAD')->where('is_active', true)->firstOrFail();
    $roadLocs = Location::whereIn('type', ['DEPOT', 'BORDER', 'WAREHOUSE', 'PORT'])->take(2)->get();

    $roadRes = $this->actingAs($admin)->post(route('shipments.store'), [
        'transport_mode' => 'ROAD',
        'vehicle_plate' => 'B 9876 TX',
        'cmr_number' => 'CMR-2026-9901',
        'carrier_id' => $roadCarrier->id,
        'customer_id' => $customer->id,
        'origin_location_id' => $roadLocs[0]->id,
        'destination_location_id' => $roadLocs[1]->id,
        'cargo_type' => 'SPICES_BULK',
        'declared_value' => 15000,
        'currency_code' => 'USD',
        'shipping_cost' => 900,
        'expected_departure_at' => now()->addDay()->format('Y-m-d\TH:i'),
        'expected_arrival_at' => now()->addDays(4)->format('Y-m-d\TH:i'),
        'items' => [
            ['description' => 'Bangka White Pepper', 'sku' => '0904.12', 'quantity' => 8, 'weight_kg' => 800, 'volume_cbm' => 3.0],
        ],
    ]);

    $roadRes->assertRedirect()->assertSessionHas('success');
    $this->assertDatabaseHas('shipments', [
        'transport_mode' => 'ROAD',
        'cmr_number' => 'CMR-2026-9901',
    ]);
});

test('updating current_location_id on shipment edit persists to database', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $shipment = Shipment::where('status', '!=', 'DELIVERED')->firstOrFail();
    $newCheckpoint = Location::where('id', '!=', $shipment->current_location_id)->firstOrFail();

    $response = $this->actingAs($admin)->put(route('shipments.update', $shipment), [
        'current_location_id' => $newCheckpoint->id,
        'notes' => 'Checkpoint updated via audit test',
    ]);

    $response->assertRedirect(route('shipments.show', $shipment));
    $this->assertDatabaseHas('shipments', [
        'id' => $shipment->id,
        'current_location_id' => $newCheckpoint->id,
    ]);
});

test('status stepper displays step number 5 when not delivered and checkmark only when delivered', function () {
    $bookedHtml = Blade::render('<x-status-stepper status="BOOKED" mode="SEA" :compact="false" />');
    expect($bookedHtml)->toMatch('/>\s*5\s*</')
        ->and(substr_count($bookedHtml, '✓'))->toBe(1); // Only CREATED is passed

    $deliveredHtml = Blade::render('<x-status-stepper status="DELIVERED" mode="SEA" :compact="false" />');
    expect($deliveredHtml)->not->toMatch('/>\s*5\s*</')
        ->and(substr_count($deliveredHtml, '✓'))->toBe(5);
});

test('analytics page displays combined open and investigating unresolved exceptions count', function () {
    $admin = User::where('role', 'admin')->firstOrFail();

    $openCount = ShipmentException::where('status', 'OPEN')->count();
    $investigatingCount = ShipmentException::where('status', 'INVESTIGATING')->count();
    $combined = $openCount + $investigatingCount;

    $response = $this->actingAs($admin)->get(route('analytics.index'));
    $response->assertOk()
        ->assertSee("{$combined} open / investigating");
});

test('exceptions filter includes all multimodal exception codes', function () {
    $admin = User::where('role', 'admin')->firstOrFail();

    $response = $this->actingAs($admin)->get(route('operations.exceptions'));
    $response->assertOk()
        ->assertSee('DOCUMENTATION_ISSUE')
        ->assertSee('FLIGHT_OFFLOAD')
        ->assertSee('BORDER_QUEUE')
        ->assertSee('VEHICLE_BREAKDOWN');
});

test('admin can create CUSTOMS location with country, country_code, and currency_code', function () {
    Http::fake();

    $admin = User::where('role', 'admin')->firstOrFail();

    $response = $this->actingAs($admin)->post(route('operations.locations.store'), [
        'unlocode' => 'IDCUS',
        'name' => 'Jakarta Customs Inspection Hub',
        'city' => 'Jakarta',
        'country' => 'Indonesia',
        'country_code' => 'ID',
        'currency_code' => 'IDR',
        'type' => 'CUSTOMS',
        'latitude' => -6.1200,
        'longitude' => 106.8900,
        'timezone' => 'Asia/Jakarta',
    ]);

    $response->assertRedirect()->assertSessionHas('success');
    $this->assertDatabaseHas('locations', [
        'unlocode' => 'IDCUS',
        'country' => 'Indonesia',
        'country_code' => 'ID',
        'type' => 'CUSTOMS',
    ]);
});

test('audit logs renders user selector dropdown and filters by user_id', function () {
    $admin = User::where('role', 'admin')->firstOrFail();
    $operator = User::where('role', 'operator')->firstOrFail();

    AuditLog::create([
        'user_id' => $operator->id,
        'action' => 'SHIPMENT_CREATED',
        'auditable_type' => Shipment::class,
        'auditable_id' => 1,
        'new_values' => ['tracking_number' => 'CTG-TEST-001'],
        'ip_address' => '127.0.0.1',
    ]);

    $response = $this->actingAs($admin)->get(route('operations.audit-logs', ['user_id' => $operator->id]));
    $response->assertOk()
        ->assertSee('<select id="audit-filter-user" name="user_id"', false)
        ->assertSee($operator->name);
});
