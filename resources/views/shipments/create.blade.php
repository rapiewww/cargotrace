@extends('layouts.app')

@section('content')
<div class="px-4 sm:px-6 lg:px-8 py-8 space-y-6 max-w-5xl mx-auto">
    <!-- Breadcrumb & Header -->
    <div class="space-y-1.5">
        <div class="flex items-center space-x-2 text-xs theme-text-muted font-mono">
            <a href="{{ route('shipments.index') }}" class="hover:text-[#9A4E1C] transition-colors">{{ __('Shipments') }}</a>
            <span>&rarr;</span>
            <span class="text-[#9A4E1C]">{{ __('New Booking') }}</span>
        </div>
        <h1 class="font-display text-2xl sm:text-3xl font-normal tracking-[-0.02em] theme-heading">
            {{ __('Create Freight Consignment') }}
        </h1>
        <p class="text-xs sm:text-sm theme-text-secondary">
            {{ __('Register shipment, schedule departure and arrival windows, and initialize milestone tracking.') }}
        </p>
    </div>

    @if($errors->any())
        <div class="p-4 rounded-xl bg-[#FAF0F0] border border-[#9E3B3B]/25 text-[#9E3B3B] text-xs space-y-1">
            <div class="font-medium">{{ __('Please correct the following:') }}</div>
            <ul class="list-disc list-inside">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Form Container -->
    <x-card class="space-y-6">
        <form action="{{ route('shipments.store') }}" method="POST" class="space-y-6" id="shipment-form">
            @csrf

            <!-- Section 1: Mode Select First -->
            <div class="space-y-4">
                <h2 class="font-display text-base font-normal theme-heading block border-b theme-border pb-2">
                    {{ __('1. Primary Transport Mode') }}
                </h2>
                <div class="max-w-xs space-y-1.5">
                    <label for="transport_mode" class="text-xs theme-text-secondary font-medium block">{{ __('Select Mode') }} <span class="text-[#9A4E1C]">*</span></label>
                    <select name="transport_mode" id="transport_mode" onchange="updateModeUI()" required class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-medium text-xs focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none transition-colors">
                        <option value="SEA" {{ old('transport_mode', 'SEA') === 'SEA' ? 'selected' : '' }}>{{ __('Ocean Freight (SEA)') }}</option>
                        <option value="AIR" {{ old('transport_mode') === 'AIR' ? 'selected' : '' }}>{{ __('Air Freight (AIR)') }}</option>
                        <option value="ROAD" {{ old('transport_mode') === 'ROAD' ? 'selected' : '' }}>{{ __('Road Freight (ROAD)') }}</option>
                    </select>
                    @error('transport_mode')
                        <span class="text-[11px] text-[#9E3B3B] block">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <!-- Section 2: Mode-Dependent Reference Fields -->
            <div class="space-y-4">
                <h2 class="font-display text-base font-normal theme-heading block border-b theme-border pb-2">
                    {{ __('2. Mode Consignment References') }}
                </h2>

                <!-- SEA Fields -->
                <div id="fields-sea" class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs mode-field-group">
                    <div class="space-y-1.5">
                        <label for="container_number" class="text-xs theme-text-secondary font-medium block">
                            {{ __('Container Number (ISO 6346)') }}
                        </label>
                        <input type="text" name="container_number" id="container_number" value="{{ old('container_number', 'MSKU 123456 5') }}" placeholder="MSKU 123456 5" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono text-xs focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none transition-colors">
                        <span class="text-[11px] theme-text-muted block">{{ __('Optional: 4 letters (owner code + U/J/Z) + 6 digits + 1 check digit') }}</span>
                        @error('container_number')
                            <span class="text-[11px] text-[#9E3B3B] block">{{ $message }}</span>
                        @enderror
                    </div>
                    <div class="space-y-1.5">
                        <label for="bill_of_lading_number" class="text-xs theme-text-secondary font-medium block">
                            {{ __('Bill of Lading Number (B/L)') }}
                        </label>
                        <input type="text" name="bill_of_lading_number" id="bill_of_lading_number" value="{{ old('bill_of_lading_number') }}" placeholder="B/L-MAEU-2026-99" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono text-xs focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none transition-colors">
                        @error('bill_of_lading_number')
                            <span class="text-[11px] text-[#9E3B3B] block">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <!-- AIR Fields -->
                <div id="fields-air" class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs mode-field-group hidden">
                    <div class="space-y-1.5">
                        <label for="awb_number" class="text-xs theme-text-secondary font-medium block">
                            {{ __('Air Waybill Number (AWB)') }} <span class="text-[#9A4E1C]">*</span>
                        </label>
                        <input type="text" name="awb_number" id="awb_number" value="{{ old('awb_number') }}" placeholder="126-12345675" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono text-xs focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none transition-colors">
                        <span class="text-[11px] theme-text-muted block">{{ __('11 digits (3-digit airline prefix + 7-digit serial + 1 check digit equal to serial mod 7)') }}</span>
                        @error('awb_number')
                            <span class="text-[11px] text-[#9E3B3B] block">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <!-- ROAD Fields -->
                <div id="fields-road" class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs mode-field-group hidden">
                    <div class="space-y-1.5">
                        <label for="vehicle_plate" class="text-xs theme-text-secondary font-medium block">
                            {{ __('Vehicle License Plate') }} <span class="text-[#9A4E1C]">*</span>
                        </label>
                        <input type="text" name="vehicle_plate" id="vehicle_plate" value="{{ old('vehicle_plate') }}" placeholder="B 9876 TX" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono text-xs focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none transition-colors">
                        @error('vehicle_plate')
                            <span class="text-[11px] text-[#9E3B3B] block">{{ $message }}</span>
                        @enderror
                    </div>
                    <div class="space-y-1.5">
                        <label for="cmr_number" class="text-xs theme-text-secondary font-medium block">
                            {{ __('CMR / Consignment Note Number') }} <span class="text-[#9A4E1C]">*</span>
                        </label>
                        <input type="text" name="cmr_number" id="cmr_number" value="{{ old('cmr_number') }}" placeholder="CMR-2026-0089" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono text-xs focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none transition-colors">
                        @error('cmr_number')
                            <span class="text-[11px] text-[#9E3B3B] block">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- Section 3: Carrier & Route (Filtered by Mode) -->
            <div class="space-y-4">
                <h2 class="font-display text-base font-normal theme-heading block border-b theme-border pb-2">
                    {{ __('3. Carrier, Customer & Route') }}
                </h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
                    <!-- Carrier -->
                    <div class="space-y-1.5">
                        <label for="carrier_id" class="text-xs theme-text-secondary font-medium block">{{ __('Carrier Line') }} <span class="text-[#9A4E1C]">*</span></label>
                        <select name="carrier_id" id="carrier_id" required class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border text-xs truncate focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none transition-colors">
                            <!-- Populated dynamically via JS -->
                        </select>
                        @error('carrier_id')
                            <span class="text-[11px] text-[#9E3B3B] block">{{ $message }}</span>
                        @enderror
                    </div>

                    <!-- Customer -->
                    <div class="space-y-1.5">
                        <label for="customer_id" class="text-xs theme-text-secondary font-medium block">{{ __('Consignee Customer') }}</label>
                        <select name="customer_id" id="customer_id" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border text-xs truncate focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none transition-colors">
                            @foreach($customers as $cust)
                                <option value="{{ $cust->id }}" {{ old('customer_id') == $cust->id ? 'selected' : '' }}>
                                    {{ $cust->company_name ?? $cust->name }} ({{ $cust->email }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Origin -->
                    <div class="space-y-1.5">
                        <label for="origin_location_id" class="text-xs theme-text-secondary font-medium block">{{ __('Origin Location') }} <span class="text-[#9A4E1C]">*</span></label>
                        <select name="origin_location_id" id="origin_location_id" required class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border text-xs truncate focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none transition-colors">
                            <!-- Populated dynamically via JS -->
                        </select>
                        @error('origin_location_id')
                            <span class="text-[11px] text-[#9E3B3B] block">{{ $message }}</span>
                        @enderror
                    </div>

                    <!-- Destination -->
                    <div class="space-y-1.5">
                        <label for="destination_location_id" class="text-xs theme-text-secondary font-medium block">{{ __('Destination Location') }} <span class="text-[#9A4E1C]">*</span></label>
                        <select name="destination_location_id" id="destination_location_id" required class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border text-xs truncate focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none transition-colors">
                            <!-- Populated dynamically via JS -->
                        </select>
                        @error('destination_location_id')
                            <span class="text-[11px] text-[#9E3B3B] block">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- Section 4: Cargo Specifications & Valuation -->
            <div class="space-y-4">
                <h2 class="font-display text-base font-normal theme-heading block border-b theme-border pb-2">
                    {{ __('4. Cargo Specifications, Valuation & Schedule') }}
                </h2>
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 text-xs">
                    <div class="space-y-1.5">
                        <label for="cargo_type" class="text-xs theme-text-secondary font-medium block">{{ __('Cargo Type') }} <span class="text-[#9A4E1C]">*</span></label>
                        <select name="cargo_type" id="cargo_type" required class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border text-xs truncate focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none transition-colors">
                            @php $oldCargoType = old('cargo_type', 'FCL'); @endphp
                            <option value="FCL" {{ $oldCargoType === 'FCL' ? 'selected' : '' }}>{{ __('FCL (Full Container Load)') }}</option>
                            <option value="LCL" {{ $oldCargoType === 'LCL' ? 'selected' : '' }}>{{ __('LCL (Less Container Load)') }}</option>
                            <option value="REEFER" {{ $oldCargoType === 'REEFER' ? 'selected' : '' }}>{{ __('Reefer (Temperature-Controlled)') }}</option>
                            <option value="AIR_FREIGHT" {{ $oldCargoType === 'AIR_FREIGHT' ? 'selected' : '' }}>{{ __('Priority Air Express') }}</option>
                            <option value="FTL" {{ $oldCargoType === 'FTL' ? 'selected' : '' }}>{{ __('FTL (Dedicated Road Truck)') }}</option>
                            <option value="GENERAL_CARGO" {{ $oldCargoType === 'GENERAL_CARGO' ? 'selected' : '' }}>{{ __('General / Palletized Cargo') }}</option>
                            <option value="SPICES_BULK" {{ $oldCargoType === 'SPICES_BULK' ? 'selected' : '' }}>{{ __('Bulk Agricultural / Dry Cargo') }}</option>
                            <option value="ESSENTIAL_OILS" {{ $oldCargoType === 'ESSENTIAL_OILS' ? 'selected' : '' }}>{{ __('Drummed Liquids / Oils') }}</option>
                        </select>
                    </div>

                    <div class="space-y-1.5">
                        <label for="declared_value" class="text-xs theme-text-secondary font-medium block">{{ __('Declared Cargo Value') }} <span class="text-[#9A4E1C]">*</span></label>
                        <input type="number" step="0.01" name="declared_value" id="declared_value" value="{{ old('declared_value', 50000) }}" required class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono text-xs focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none transition-colors">
                    </div>

                    <div class="space-y-1.5">
                        <label for="currency_code" class="text-xs theme-text-secondary font-medium block">{{ __('Currency Code') }} <span class="text-[#9A4E1C]">*</span></label>
                        <select name="currency_code" id="currency_code" required class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono text-xs focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none transition-colors">
                            @php $oldCurrency = old('currency_code', 'USD'); @endphp
                            <option value="USD" {{ $oldCurrency === 'USD' ? 'selected' : '' }}>USD - US Dollar</option>
                            <option value="EUR" {{ $oldCurrency === 'EUR' ? 'selected' : '' }}>EUR - Euro</option>
                            <option value="INR" {{ $oldCurrency === 'INR' ? 'selected' : '' }}>INR - Indian Rupee</option>
                            <option value="IDR" {{ $oldCurrency === 'IDR' ? 'selected' : '' }}>IDR - Indonesian Rupiah</option>
                            <option value="SGD" {{ $oldCurrency === 'SGD' ? 'selected' : '' }}>SGD - Singapore Dollar</option>
                            <option value="AED" {{ $oldCurrency === 'AED' ? 'selected' : '' }}>AED - UAE Dirham</option>
                            <option value="GBP" {{ $oldCurrency === 'GBP' ? 'selected' : '' }}>GBP - British Pound</option>
                        </select>
                    </div>

                    <div class="space-y-1.5">
                        <label for="shipping_cost" class="text-xs theme-text-secondary font-medium block">{{ __('Shipping Cost') }}</label>
                        <input type="number" step="0.01" name="shipping_cost" id="shipping_cost" value="{{ old('shipping_cost', 2500) }}" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono text-xs focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none transition-colors">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
                    <div class="space-y-1.5">
                        <label for="expected_departure_at" class="text-xs theme-text-secondary font-medium block">{{ __('Expected Departure') }} <span class="text-[#9A4E1C]">*</span></label>
                        <input type="datetime-local" name="expected_departure_at" id="expected_departure_at" required value="{{ old('expected_departure_at', now()->addDay()->format('Y-m-d\TH:i')) }}" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none transition-colors font-mono text-xs">
                        @error('expected_departure_at')
                            <span class="text-[11px] text-[#9E3B3B] block">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="space-y-1.5">
                        <label for="expected_arrival_at" class="text-xs theme-text-secondary font-medium block">{{ __('Expected Arrival (ETA)') }} <span class="text-[#9A4E1C]">*</span></label>
                        <input type="datetime-local" name="expected_arrival_at" id="expected_arrival_at" required value="{{ old('expected_arrival_at', now()->addDays(10)->format('Y-m-d\TH:i')) }}" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none transition-colors font-mono text-xs">
                        @error('expected_arrival_at')
                            <span class="text-[11px] text-[#9E3B3B] block">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="space-y-1.5">
                        <label for="reference_number" class="text-xs theme-text-secondary font-medium block">{{ __('PO / Customer Ref') }}</label>
                        <input type="text" name="reference_number" id="reference_number" value="{{ old('reference_number') }}" placeholder="PO-2026-XYZ" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono text-xs focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none transition-colors">
                    </div>
                </div>
            </div>

            <!-- Section 5: Cargo Line Items -->
            <div class="space-y-4">
                <div class="flex items-center justify-between border-b theme-border pb-2">
                    <h2 class="font-display text-base font-normal theme-heading block">
                        {{ __('5. Cargo Line Items (Manifest)') }}
                    </h2>
                    <button type="button" id="add-item-row-btn" onclick="addItemRow()" class="px-3 py-1.5 rounded-lg theme-card-elevated hover:bg-[#EAE6DD] theme-heading text-xs font-medium border theme-border transition-colors cursor-pointer">
                        + {{ __('Add Item Row') }}
                    </button>
                </div>

                @php
                    $oldItems = old('items', [[
                        'description' => 'Palletized Industrial Electronics',
                        'sku' => '8504.40',
                        'quantity' => 10,
                        'weight_kg' => 1200,
                        'volume_cbm' => 4.5,
                    ]]);
                    if (!is_array($oldItems) || count($oldItems) === 0) {
                        $oldItems = [[
                            'description' => 'Palletized Industrial Electronics',
                            'sku' => '8504.40',
                            'quantity' => 10,
                            'weight_kg' => 1200,
                            'volume_cbm' => 4.5,
                        ]];
                    }
                    $oldItems = array_values($oldItems);
                @endphp

                <div id="items-container" class="space-y-3">
                    @foreach($oldItems as $idx => $item)
                        <div class="p-4 rounded-xl theme-card-elevated border theme-border grid grid-cols-1 sm:grid-cols-6 gap-3 text-xs item-row">
                            <div class="sm:col-span-2 space-y-1">
                                <label for="item-{{ $idx }}-description" class="text-[11px] theme-text-secondary font-medium block">{{ __('Description') }} <span class="text-[#9A4E1C]">*</span></label>
                                <input id="item-{{ $idx }}-description" type="text" name="items[{{ $idx }}][description]" value="{{ $item['description'] ?? '' }}" required class="w-full px-3 py-1.5 rounded-lg theme-input border theme-border text-xs focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
                            </div>
                            <div class="space-y-1">
                                <label for="item-{{ $idx }}-sku" class="text-[11px] theme-text-secondary font-medium block">{{ __('HS Code / SKU') }}</label>
                                <input id="item-{{ $idx }}-sku" type="text" name="items[{{ $idx }}][sku]" value="{{ $item['sku'] ?? '' }}" placeholder="3301.29" class="w-full px-3 py-1.5 rounded-lg theme-input border theme-border font-mono text-xs focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
                            </div>
                            <div class="space-y-1">
                                <label for="item-{{ $idx }}-quantity" class="text-[11px] theme-text-secondary font-medium block">{{ __('Qty') }} <span class="text-[#9A4E1C]">*</span></label>
                                <input id="item-{{ $idx }}-quantity" type="number" min="1" name="items[{{ $idx }}][quantity]" value="{{ $item['quantity'] ?? 1 }}" required class="w-full px-3 py-1.5 rounded-lg theme-input border theme-border font-mono text-xs focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
                            </div>
                            <div class="space-y-1">
                                <label for="item-{{ $idx }}-weight" class="text-[11px] theme-text-secondary font-medium block">{{ __('Weight (kg)') }} <span class="text-[#9A4E1C]">*</span></label>
                                <input id="item-{{ $idx }}-weight" type="number" step="0.01" min="0" name="items[{{ $idx }}][weight_kg]" value="{{ $item['weight_kg'] ?? 100 }}" required class="w-full px-3 py-1.5 rounded-lg theme-input border theme-border font-mono text-xs focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
                            </div>
                            <div class="space-y-1 flex items-end">
                                <div class="w-full space-y-1">
                                    <label for="item-{{ $idx }}-volume" class="text-[11px] theme-text-secondary font-medium block">{{ __('Volume (CBM)') }} <span class="text-[#9A4E1C]">*</span></label>
                                    <input id="item-{{ $idx }}-volume" type="number" step="0.01" min="0" name="items[{{ $idx }}][volume_cbm]" value="{{ $item['volume_cbm'] ?? 0.5 }}" required class="w-full px-3 py-1.5 rounded-lg theme-input border theme-border font-mono text-xs focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
                                </div>
                                @if($idx > 0)
                                    <button type="button" onclick="this.closest('.item-row').remove()" class="ml-2 mb-1 px-2 py-1 rounded text-[#9E3B3B] hover:bg-[#FAF0F0] font-semibold cursor-pointer" aria-label="{{ __('Remove item') }}">&times;</button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Submit / Actions -->
            <div class="pt-4 border-t theme-border flex items-center justify-between">
                <a href="{{ route('shipments.index') }}" class="text-xs theme-text-secondary hover:theme-heading transition-colors">{{ __('Cancel') }}</a>
                <button type="submit" class="px-6 py-2.5 rounded-full bg-[#141413] hover:bg-[#9A4E1C] text-[#F3F1EC] font-medium text-xs transition-colors cursor-pointer">
                    {{ __('Save & Initialize Milestones') }}
                </button>
            </div>
        </form>
    </x-card>
</div>
@endsection

@push('scripts')
<script>
    const carriersData = @json($carriers);
    const locationsData = @json($locations);
    const oldCarrierId = @json(old('carrier_id'));
    const oldOriginId = @json(old('origin_location_id'));
    const oldDestId = @json(old('destination_location_id'));

    function isLocationValidForMode(loc, mode) {
        const type = (loc.type || '').toUpperCase();
        if (mode === 'SEA') {
            return type === 'PORT' || type === 'SEAPORT';
        }
        if (mode === 'AIR') {
            return type === 'AIRPORT';
        }
        if (mode === 'ROAD') {
            return ['DEPOT', 'BORDER', 'HUB', 'WAREHOUSE', 'CUSTOMS', 'PORT', 'SEAPORT', 'AIRPORT'].includes(type);
        }
        return true;
    }

    function setGroupEnabled(groupId, enabled) {
        const groupEl = document.getElementById(groupId);
        if (!groupEl) return;
        groupEl.classList.toggle('hidden', !enabled);
        groupEl.querySelectorAll('input, select, textarea').forEach(el => {
            el.disabled = !enabled;
        });
    }

    function updateModeUI() {
        const mode = document.getElementById('transport_mode').value;

        // Toggle reference field visibility and disable inactive groups so hidden defaults never submit
        setGroupEnabled('fields-sea', mode === 'SEA');
        setGroupEnabled('fields-air', mode === 'AIR');
        setGroupEnabled('fields-road', mode === 'ROAD');

        const awbEl = document.getElementById('awb_number');
        const plateEl = document.getElementById('vehicle_plate');
        const cmrEl = document.getElementById('cmr_number');
        if (awbEl) awbEl.required = (mode === 'AIR');
        if (plateEl) plateEl.required = (mode === 'ROAD');
        if (cmrEl) cmrEl.required = (mode === 'ROAD');

        // Filter Carriers
        const carrierSelect = document.getElementById('carrier_id');
        const currentCarrier = carrierSelect.value || oldCarrierId;
        carrierSelect.innerHTML = '';
        const matchingCarriers = carriersData.filter(c => (c.mode || '').toUpperCase() === mode);

        if (matchingCarriers.length === 0) {
            const emptyOpt = document.createElement('option');
            emptyOpt.value = '';
            emptyOpt.disabled = true;
            emptyOpt.selected = true;
            emptyOpt.textContent = @json(__('No carriers available for this mode'));
            carrierSelect.appendChild(emptyOpt);
        } else {
            const carrierMatches = matchingCarriers.some(c => String(c.id) === String(currentCarrier));
            matchingCarriers.forEach((c, idx) => {
                const opt = document.createElement('option');
                opt.value = c.id;
                opt.textContent = `${c.name} (${c.code})`;
                if ((carrierMatches && String(c.id) === String(currentCarrier)) || (!carrierMatches && idx === 0)) {
                    opt.selected = true;
                }
                carrierSelect.appendChild(opt);
            });
        }

        // Filter Locations
        const matchingLocs = locationsData.filter(l => isLocationValidForMode(l, mode));
        const originSelect = document.getElementById('origin_location_id');
        const destSelect = document.getElementById('destination_location_id');
        const currentOrigin = originSelect.value || oldOriginId;
        const currentDest = destSelect.value || oldDestId;

        originSelect.innerHTML = '';
        destSelect.innerHTML = '';

        if (matchingLocs.length === 0) {
            [originSelect, destSelect].forEach(sel => {
                const emptyOpt = document.createElement('option');
                emptyOpt.value = '';
                emptyOpt.disabled = true;
                emptyOpt.selected = true;
                emptyOpt.textContent = @json(__('No locations available for this mode'));
                sel.appendChild(emptyOpt);
            });
            return;
        }

        const originMatches = matchingLocs.some(l => String(l.id) === String(currentOrigin));
        matchingLocs.forEach((l, idx) => {
            const opt = document.createElement('option');
            opt.value = l.id;
            opt.textContent = `${l.name} (${l.display_code || l.unlocode}) [${l.type}]`;
            if ((originMatches && String(l.id) === String(currentOrigin)) || (!originMatches && idx === 0)) {
                opt.selected = true;
            }
            originSelect.appendChild(opt);
        });

        const selectedOriginId = originSelect.value;
        const destMatches = matchingLocs.some(l => String(l.id) === String(currentDest))
            && String(currentDest) !== String(selectedOriginId);
        const fallbackDest = matchingLocs.find(l => String(l.id) !== String(selectedOriginId)) || matchingLocs[0];

        matchingLocs.forEach(l => {
            const opt = document.createElement('option');
            opt.value = l.id;
            opt.textContent = `${l.name} (${l.display_code || l.unlocode}) [${l.type}]`;
            if ((destMatches && String(l.id) === String(currentDest))
                || (!destMatches && fallbackDest && String(l.id) === String(fallbackDest.id))) {
                opt.selected = true;
            }
            destSelect.appendChild(opt);
        });
    }

    document.addEventListener('DOMContentLoaded', updateModeUI);

    let itemIdx = {{ count($oldItems) }};
    function addItemRow() {
        const container = document.getElementById('items-container');
        const idx = itemIdx;
        const row = document.createElement('div');
        row.className = "p-4 rounded-xl theme-card-elevated border theme-border grid grid-cols-1 sm:grid-cols-6 gap-3 text-xs item-row";
        row.innerHTML = `
            <div class="sm:col-span-2 space-y-1">
                <label for="item-${idx}-description" class="text-[11px] theme-text-secondary font-medium block">{{ __('Description') }} <span class="text-[#9A4E1C]">*</span></label>
                <input id="item-${idx}-description" type="text" name="items[${idx}][description]" required placeholder="{{ __('Cargo Item Name') }}" class="w-full px-3 py-1.5 rounded-lg theme-input border theme-border text-xs focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
            </div>
            <div class="space-y-1">
                <label for="item-${idx}-sku" class="text-[11px] theme-text-secondary font-medium block">{{ __('HS Code / SKU') }}</label>
                <input id="item-${idx}-sku" type="text" name="items[${idx}][sku]" placeholder="0908.11" class="w-full px-3 py-1.5 rounded-lg theme-input border theme-border font-mono text-xs focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
            </div>
            <div class="space-y-1">
                <label for="item-${idx}-quantity" class="text-[11px] theme-text-secondary font-medium block">{{ __('Qty') }} <span class="text-[#9A4E1C]">*</span></label>
                <input id="item-${idx}-quantity" type="number" min="1" name="items[${idx}][quantity]" value="1" required class="w-full px-3 py-1.5 rounded-lg theme-input border theme-border font-mono text-xs focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
            </div>
            <div class="space-y-1">
                <label for="item-${idx}-weight" class="text-[11px] theme-text-secondary font-medium block">{{ __('Weight (kg)') }} <span class="text-[#9A4E1C]">*</span></label>
                <input id="item-${idx}-weight" type="number" step="0.01" min="0" name="items[${idx}][weight_kg]" value="100" required class="w-full px-3 py-1.5 rounded-lg theme-input border theme-border font-mono text-xs focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
            </div>
            <div class="space-y-1 flex items-end">
                <div class="w-full space-y-1">
                    <label for="item-${idx}-volume" class="text-[11px] theme-text-secondary font-medium block">{{ __('Volume (CBM)') }}</label>
                    <input id="item-${idx}-volume" type="number" step="0.01" min="0" name="items[${idx}][volume_cbm]" value="0.5" required class="w-full px-3 py-1.5 rounded-lg theme-input border theme-border font-mono text-xs focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
                </div>
                <button type="button" onclick="this.closest('.item-row').remove()" class="ml-2 mb-1 px-2 py-1 rounded text-[#9E3B3B] hover:bg-[#FAF0F0] font-semibold cursor-pointer" aria-label="{{ __('Remove item') }}">&times;</button>
            </div>
        `;
        container.appendChild(row);
        itemIdx++;
    }
</script>
@endpush
