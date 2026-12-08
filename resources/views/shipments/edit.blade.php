@extends('layouts.app')

@section('content')
<div class="px-4 sm:px-6 lg:px-8 py-8 space-y-6 max-w-5xl mx-auto">
    <!-- Breadcrumb & Header -->
    <div class="space-y-1.5">
        <div class="flex items-center space-x-2 text-xs theme-text-muted font-mono">
            <a href="{{ route('shipments.index') }}" class="hover:text-[#9A4E1C] transition-colors">{{ __('Shipments') }}</a>
            <span>&rarr;</span>
            <a href="{{ route('shipments.show', $shipment) }}" class="hover:text-[#9A4E1C] font-mono transition-colors">{{ $shipment->tracking_number }}</a>
            <span>&rarr;</span>
            <span class="text-[#9A4E1C] font-medium">{{ __('Edit Manifest') }}</span>
        </div>
        <h1 class="font-display text-2xl sm:text-3xl font-normal tracking-[-0.02em] theme-heading">
            {{ __('Edit Cargo Manifest:') }} <span class="font-mono text-[#9A4E1C]">{{ $shipment->tracking_number }}</span>
        </h1>
        <p class="text-xs sm:text-sm theme-text-secondary">
            {{ __('Update routing, schedule windows, status progression, and re-evaluate ETA calculations.') }}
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

    <x-card class="space-y-6">
        <form action="{{ route('shipments.update', $shipment) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <!-- Section 1: Mode Select First -->
            <div class="space-y-4">
                <h2 class="font-display text-base font-normal theme-heading block border-b theme-border pb-2">
                    {{ __('1. Primary Transport Mode') }}
                </h2>
                <div class="max-w-xs space-y-1.5">
                    <label for="transport_mode" class="text-xs theme-text-secondary font-medium block">{{ __('Select Mode') }} <span class="text-[#9A4E1C]">*</span></label>
                    <select name="transport_mode" id="transport_mode" onchange="updateModeUI()" required class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-medium text-xs focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none transition-colors">
                        <option value="SEA" {{ old('transport_mode', $shipment->transport_mode ?? 'SEA') === 'SEA' ? 'selected' : '' }}>{{ __('Ocean Freight (SEA)') }}</option>
                        <option value="AIR" {{ old('transport_mode', $shipment->transport_mode ?? 'SEA') === 'AIR' ? 'selected' : '' }}>{{ __('Air Freight (AIR)') }}</option>
                        <option value="ROAD" {{ old('transport_mode', $shipment->transport_mode ?? 'SEA') === 'ROAD' ? 'selected' : '' }}>{{ __('Road Freight (ROAD)') }}</option>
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
                        <input type="text" name="container_number" id="container_number" value="{{ old('container_number', $shipment->formatted_container_number ?? $shipment->container_number) }}" placeholder="MSKU 123456 5" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono text-xs focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
                        <span class="text-[11px] theme-text-muted block">{{ __('ISO 6346 compliant format') }}</span>
                        @error('container_number')
                            <span class="text-[11px] text-[#9E3B3B] block">{{ $message }}</span>
                        @enderror
                    </div>
                    <div class="space-y-1.5">
                        <label for="bill_of_lading_number" class="text-xs theme-text-secondary font-medium block">
                            {{ __('Bill of Lading Number (B/L)') }}
                        </label>
                        <input type="text" name="bill_of_lading_number" id="bill_of_lading_number" value="{{ old('bill_of_lading_number', $shipment->bill_of_lading_number) }}" placeholder="B/L-MAEU-2026-99" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono text-xs focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
                        @error('bill_of_lading_number')
                            <span class="text-[11px] text-[#9E3B3B] block">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <!-- AIR Fields -->
                <div id="fields-air" class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs mode-field-group hidden">
                    <div class="space-y-1.5">
                        <label for="awb_number" class="text-xs theme-text-secondary font-medium block">
                            {{ __('Air Waybill Number (AWB)') }}
                        </label>
                        <input type="text" name="awb_number" id="awb_number" value="{{ old('awb_number', $shipment->formatted_awb_number ?? $shipment->awb_number) }}" placeholder="126-12345675" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono text-xs focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
                        <span class="text-[11px] theme-text-muted block">{{ __('11-digit AWB (airline prefix + serial + mod 7 check digit)') }}</span>
                        @error('awb_number')
                            <span class="text-[11px] text-[#9E3B3B] block">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <!-- ROAD Fields -->
                <div id="fields-road" class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs mode-field-group hidden">
                    <div class="space-y-1.5">
                        <label for="vehicle_plate" class="text-xs theme-text-secondary font-medium block">
                            {{ __('Vehicle License Plate') }}
                        </label>
                        <input type="text" name="vehicle_plate" id="vehicle_plate" value="{{ old('vehicle_plate', $shipment->vehicle_plate) }}" placeholder="B 9876 TX" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono text-xs focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
                        @error('vehicle_plate')
                            <span class="text-[11px] text-[#9E3B3B] block">{{ $message }}</span>
                        @enderror
                    </div>
                    <div class="space-y-1.5">
                        <label for="cmr_number" class="text-xs theme-text-secondary font-medium block">
                            {{ __('CMR / Consignment Note Number') }}
                        </label>
                        <input type="text" name="cmr_number" id="cmr_number" value="{{ old('cmr_number', $shipment->cmr_number) }}" placeholder="CMR-2026-0089" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono text-xs focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
                        @error('cmr_number')
                            <span class="text-[11px] text-[#9E3B3B] block">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- Section 3: Carrier & Route Corridors -->
            <div class="space-y-4">
                <h2 class="font-display text-base font-normal theme-heading block border-b theme-border pb-2">
                    {{ __('3. Carrier, Customer & Route Corridors') }}
                </h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
                    <!-- Carrier -->
                    <div class="space-y-1.5">
                        <label for="carrier_id" class="text-xs theme-text-secondary font-medium block">{{ __('Carrier Line') }} <span class="text-[#9A4E1C]">*</span></label>
                        <select name="carrier_id" id="carrier_id" required class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono text-xs truncate focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none transition-colors">
                            <!-- Populated dynamically via JS -->
                        </select>
                        @error('carrier_id')
                            <span class="text-[11px] text-[#9E3B3B] block">{{ $message }}</span>
                        @enderror
                    </div>

                    <!-- Customer -->
                    <div class="space-y-1.5">
                        <label for="customer_id" class="text-xs theme-text-secondary font-medium block">{{ __('Consignee Customer') }}</label>
                        <select name="customer_id" id="customer_id" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono text-xs truncate focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none transition-colors">
                            @foreach($customers as $cust)
                                <option value="{{ $cust->id }}" {{ old('customer_id', $shipment->customer_id) == $cust->id ? 'selected' : '' }}>
                                    {{ $cust->company_name ?? $cust->name }} ({{ $cust->email }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Origin -->
                    <div class="space-y-1.5">
                        <label for="origin_location_id" class="text-xs theme-text-secondary font-medium block">{{ __('Origin Location') }} <span class="text-[#9A4E1C]">*</span></label>
                        <select name="origin_location_id" id="origin_location_id" required class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono text-xs truncate focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none transition-colors">
                            <!-- Populated dynamically via JS -->
                        </select>
                        @error('origin_location_id')
                            <span class="text-[11px] text-[#9E3B3B] block">{{ $message }}</span>
                        @enderror
                    </div>

                    <!-- Destination -->
                    <div class="space-y-1.5">
                        <label for="destination_location_id" class="text-xs theme-text-secondary font-medium block">{{ __('Destination Location') }} <span class="text-[#9A4E1C]">*</span></label>
                        <select name="destination_location_id" id="destination_location_id" required class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono text-xs truncate focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none transition-colors">
                            <!-- Populated dynamically via JS -->
                        </select>
                        @error('destination_location_id')
                            <span class="text-[11px] text-[#9E3B3B] block">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- Section 4: Status Progression & Checkpoint -->
            <div class="space-y-4">
                <h2 class="font-display text-base font-normal theme-heading block border-b theme-border pb-2">
                    {{ __('4. Status Progression & Current Terminal') }}
                </h2>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
                    <div class="space-y-1.5">
                        <label for="status" class="text-xs theme-text-secondary font-medium block">{{ __('Lifecycle Status') }}</label>
                        <select name="status" id="status" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono text-xs truncate focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none transition-colors">
                            @foreach(['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'] as $st)
                                <option value="{{ $st }}" {{ old('status', $shipment->status) === $st ? 'selected' : '' }}>
                                    {{ \App\Models\Shipment::statusDisplayLabel($st, $shipment->transport_mode ?? 'SEA') }} ({{ $st }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-1.5">
                        <label for="current_location_id" class="text-xs theme-text-secondary font-medium block">{{ __('Current Checkpoint Location') }}</label>
                        <select name="current_location_id" id="current_location_id" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono text-xs truncate focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none transition-colors">
                            <option value="">{{ __('No Checkpoint Selected') }}</option>
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}" {{ old('current_location_id', $shipment->current_location_id) == $loc->id ? 'selected' : '' }}>
                                    {{ $loc->name }} ({{ $loc->display_code }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-1.5">
                        <label for="cargo_type" class="text-xs theme-text-secondary font-medium block">{{ __('Cargo Type') }} <span class="text-[#9A4E1C]">*</span></label>
                        <select name="cargo_type" id="cargo_type" required class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono text-xs truncate focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none transition-colors">
                            @foreach(['FCL', 'LCL', 'REEFER', 'AIR_FREIGHT', 'FTL', 'GENERAL_CARGO', 'BULK', 'SPICES_BULK', 'ESSENTIAL_OILS'] as $ct)
                                <option value="{{ $ct }}" {{ old('cargo_type', $shipment->cargo_type) === $ct ? 'selected' : '' }}>{{ $ct }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <!-- Section 5: Schedule Windows & Valuation -->
            <div class="space-y-4">
                <h2 class="font-display text-base font-normal theme-heading block border-b theme-border pb-2">
                    {{ __('5. Schedule Windows & Valuation') }}
                </h2>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
                    <div class="space-y-1.5">
                        <label for="expected_departure_at" class="text-xs theme-text-secondary font-medium block">{{ __('Expected Departure') }} <span class="text-[#9A4E1C]">*</span></label>
                        <input type="datetime-local" name="expected_departure_at" id="expected_departure_at" required value="{{ old('expected_departure_at', $shipment->expected_departure_at?->format('Y-m-d\TH:i')) }}" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono text-xs focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
                    </div>

                    <div class="space-y-1.5">
                        <label for="expected_arrival_at" class="text-xs theme-text-secondary font-medium block">{{ __('Expected Arrival Window') }} <span class="text-[#9A4E1C]">*</span></label>
                        <input type="datetime-local" name="expected_arrival_at" id="expected_arrival_at" required value="{{ old('expected_arrival_at', $shipment->expected_arrival_at?->format('Y-m-d\TH:i')) }}" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono text-xs focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
                    </div>

                    <div class="space-y-1.5">
                        <label for="estimated_arrival_at" class="text-xs theme-text-secondary font-medium block">{{ __('Estimated Arrival (ETA)') }}</label>
                        <input type="datetime-local" name="estimated_arrival_at" id="estimated_arrival_at" value="{{ old('estimated_arrival_at', $shipment->estimated_arrival_at?->format('Y-m-d\TH:i')) }}" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono text-xs focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 text-xs">
                    <div class="space-y-1.5">
                        <label for="declared_value" class="text-xs theme-text-secondary font-medium block">{{ __('Declared Cargo Value') }}</label>
                        <input type="number" step="0.01" name="declared_value" id="declared_value" value="{{ old('declared_value', $shipment->declared_value) }}" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono text-xs focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
                    </div>

                    <div class="space-y-1.5">
                        <label for="currency_code" class="text-xs theme-text-secondary font-medium block">{{ __('Currency Code') }}</label>
                        <select name="currency_code" id="currency_code" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono text-xs focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
                            @foreach(['USD', 'EUR', 'INR', 'IDR', 'SGD', 'AED', 'GBP'] as $cur)
                                <option value="{{ $cur }}" {{ old('currency_code', $shipment->currency_code) === $cur ? 'selected' : '' }}>{{ $cur }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-1.5">
                        <label for="shipping_cost" class="text-xs theme-text-secondary font-medium block">{{ __('Shipping Cost') }}</label>
                        <input type="number" step="0.01" name="shipping_cost" id="shipping_cost" value="{{ old('shipping_cost', $shipment->shipping_cost) }}" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono text-xs focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
                    </div>

                    <div class="space-y-1.5">
                        <label for="reference_number" class="text-xs theme-text-secondary font-medium block">{{ __('Customer Reference') }}</label>
                        <input type="text" name="reference_number" id="reference_number" value="{{ old('reference_number', $shipment->reference_number) }}" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono text-xs focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label for="notes" class="text-xs theme-text-secondary font-medium block">{{ __('Operational Notes') }}</label>
                    <textarea name="notes" id="notes" rows="2" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border text-xs focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">{{ old('notes', $shipment->notes) }}</textarea>
                </div>
            </div>

            <!-- Submit Buttons -->
            <div class="pt-4 border-t theme-border flex items-center justify-between">
                <a href="{{ route('shipments.show', $shipment) }}" class="text-xs theme-text-secondary hover:theme-heading transition-colors">{{ __('Cancel') }}</a>
                <button type="submit" class="px-6 py-2.5 rounded-full bg-[#141413] hover:bg-[#9A4E1C] text-[#F3F1EC] font-medium text-xs transition-colors cursor-pointer">
                    {{ __('Save Changes & Re-evaluate Schedule') }}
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
    const initialCarrierId = @json(old('carrier_id', $shipment->carrier_id));
    const initialOriginId = @json(old('origin_location_id', $shipment->origin_location_id));
    const initialDestId = @json(old('destination_location_id', $shipment->destination_location_id));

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

        // Toggle reference field visibility and disable inactive groups
        setGroupEnabled('fields-sea', mode === 'SEA');
        setGroupEnabled('fields-air', mode === 'AIR');
        setGroupEnabled('fields-road', mode === 'ROAD');

        // Filter Carriers
        const carrierSelect = document.getElementById('carrier_id');
        const currentCarrier = carrierSelect.value || initialCarrierId;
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
        const currentOrigin = originSelect.value || initialOriginId;
        const currentDest = destSelect.value || initialDestId;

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
</script>
@endpush
