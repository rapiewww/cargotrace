@extends('layouts.app')

@section('content')
<div class="px-4 sm:px-6 lg:px-8 py-8 space-y-6 max-w-6xl mx-auto">
    <div class="space-y-1.5">
        <div class="flex items-center space-x-2 text-xs theme-text-muted font-mono">
            <a href="{{ route('quotes.index') }}" class="hover:text-[#9A4E1C] transition-colors">{{ __('Freight Quotations') }}</a>
            <span>&rarr;</span>
            <span class="text-[#9A4E1C]">{{ __('Rate Calculator & Request') }}</span>
        </div>
        <h1 class="font-display text-2xl sm:text-3xl font-normal tracking-[-0.02em] theme-heading">
            {{ __('Request Multimodal Freight Quote') }}
        </h1>
        <p class="text-xs sm:text-sm theme-text-secondary">
            {{ __('Calculate deterministic freight tariffs from route distance, chargeable weight, cargo protection, and live FX rates before operator approval.') }}
        </p>
    </div>

    @if($errors->any())
        <div role="alert" class="p-4 rounded-xl bg-[#FAF0F0] border border-[#9E3B3B]/25 text-[#9E3B3B] text-xs space-y-1">
            <div class="font-medium">{{ __('Please review the highlighted quote fields:') }}</div>
            <ul class="list-disc list-inside">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Left: Quote Request Form -->
        <div class="lg:col-span-7">
            <x-card>
                <form id="quote-request-form" action="{{ route('quotes.store') }}" method="POST" class="space-y-5 text-xs">
                    @csrf

                    @if(! $user->isCustomer() && $customers->isNotEmpty())
                        <div class="space-y-1.5">
                            <label for="quote-customer" class="text-xs theme-text-secondary font-medium block">{{ __('Customer Account') }}</label>
                            <select id="quote-customer" name="customer_id" class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg theme-input border theme-border focus:border-[#9A4E1C] focus:outline-none">
                                @foreach($customers as $cust)
                                    <option value="{{ $cust->id }}" {{ (string) old('customer_id') === (string) $cust->id ? 'selected' : '' }}>
                                        {{ $cust->company_name ?? $cust->name }} ({{ $cust->email }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <!-- Multimodal Cargo Presets -->
                    <div class="p-3.5 rounded-lg theme-card-elevated border theme-border space-y-2">
                        <span class="text-[11px] font-medium theme-text-secondary block">{{ __('Cargo Load Presets (Sea, Air & Road)') }}</span>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" data-preset="sea_fcl" class="preset-btn min-h-[40px] sm:min-h-[36px] px-3 py-1.5 rounded-lg bg-white border border-[#141413]/14 hover:border-[#9A4E1C] text-xs theme-heading transition-colors cursor-pointer">
                                {{ __('Industrial Electronics (SEA FCL)') }}
                            </button>
                            <button type="button" data-preset="air_hazmat" class="preset-btn min-h-[40px] sm:min-h-[36px] px-3 py-1.5 rounded-lg bg-white border border-[#141413]/14 hover:border-[#9A4E1C] text-xs theme-heading transition-colors cursor-pointer">
                                {{ __('Cold-Chain Diagnostics (AIR Hazmat)') }}
                            </button>
                            <button type="button" data-preset="road_ftl" class="preset-btn min-h-[40px] sm:min-h-[36px] px-3 py-1.5 rounded-lg bg-white border border-[#141413]/14 hover:border-[#9A4E1C] text-xs theme-heading transition-colors cursor-pointer">
                                {{ __('CNC Machinery Assemblies (ROAD FTL)') }}
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="space-y-1.5">
                            <label for="quote-mode" class="text-xs theme-text-secondary font-medium block">{{ __('Transport Mode') }}</label>
                            <select id="quote-mode" name="transport_mode" required class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono focus:border-[#9A4E1C] focus:outline-none">
                                <option value="SEA" {{ old('transport_mode', 'SEA') === 'SEA' ? 'selected' : '' }}>SEA (Maritime)</option>
                                <option value="AIR" {{ old('transport_mode') === 'AIR' ? 'selected' : '' }}>AIR (Air Freight)</option>
                                <option value="ROAD" {{ old('transport_mode') === 'ROAD' ? 'selected' : '' }}>ROAD (Haulage)</option>
                            </select>
                        </div>
                        <div class="space-y-1.5">
                            <label for="quote-cargo-type" class="text-xs theme-text-secondary font-medium block">{{ __('Cargo Service Type') }}</label>
                            <select id="quote-cargo-type" name="cargo_type" required class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono focus:border-[#9A4E1C] focus:outline-none">
                                <option value="FCL" {{ old('cargo_type', 'FCL') === 'FCL' ? 'selected' : '' }}>FCL (Full Container)</option>
                                <option value="REEFER" {{ old('cargo_type') === 'REEFER' ? 'selected' : '' }}>REEFER (Temp Controlled)</option>
                                <option value="LCL" {{ old('cargo_type') === 'LCL' ? 'selected' : '' }}>LCL (Consolidation)</option>
                                <option value="AIR_FREIGHT" {{ old('cargo_type') === 'AIR_FREIGHT' ? 'selected' : '' }}>AIR_FREIGHT</option>
                                <option value="FTL" {{ old('cargo_type') === 'FTL' ? 'selected' : '' }}>FTL (Dedicated Truck)</option>
                            </select>
                        </div>
                        <div class="space-y-1.5">
                            <label for="quote-incoterms" class="text-xs theme-text-secondary font-medium block">{{ __('Incoterms') }}</label>
                            <select id="quote-incoterms" name="incoterms" required class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono focus:border-[#9A4E1C] focus:outline-none">
                                @foreach(['FOB', 'CIF', 'EXW', 'DDP', 'CFR'] as $term)
                                    <option value="{{ $term }}" {{ old('incoterms', 'FOB') === $term ? 'selected' : '' }}>{{ $term }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <label for="quote-origin" class="text-xs theme-text-secondary font-medium block">{{ __('Origin Hub') }}</label>
                            <select id="quote-origin" name="origin_location_id" required class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg theme-input border theme-border focus:border-[#9A4E1C] focus:outline-none">
                                @foreach($locations as $loc)
                                    <option value="{{ $loc->id }}" data-loc-type="{{ strtoupper($loc->type) }}" data-loc-code="{{ $loc->display_code }}" {{ (string) old('origin_location_id') === (string) $loc->id ? 'selected' : '' }}>
                                        {{ $loc->display_code }} : {{ $loc->short_name }} ({{ $loc->country_code }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="space-y-1.5">
                            <label for="quote-destination" class="text-xs theme-text-secondary font-medium block">{{ __('Destination Hub') }}</label>
                            <select id="quote-destination" name="destination_location_id" required class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg theme-input border theme-border focus:border-[#9A4E1C] focus:outline-none">
                                @foreach($locations as $loc)
                                    <option value="{{ $loc->id }}" data-loc-type="{{ strtoupper($loc->type) }}" data-loc-code="{{ $loc->display_code }}" {{ (string) old('destination_location_id') === (string) $loc->id ? 'selected' : '' }}>
                                        {{ $loc->display_code }} : {{ $loc->short_name }} ({{ $loc->country_code }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="sm:col-span-2 space-y-1.5">
                            <label for="quote-commodity" class="text-xs theme-text-secondary font-medium block">{{ __('Commodity Description') }} <span class="text-[#9A4E1C]">*</span></label>
                            <input id="quote-commodity" type="text" name="commodity_description" required value="{{ old('commodity_description', 'Palletized Industrial Electronics') }}" class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg theme-input border theme-border focus:border-[#9A4E1C] focus:outline-none">
                        </div>
                        <div class="space-y-1.5">
                            <label for="quote-hs-code" class="text-xs theme-text-secondary font-medium block">{{ __('HS Code') }}</label>
                            <input id="quote-hs-code" type="text" name="hs_code" value="{{ old('hs_code', '8504.40') }}" placeholder="8504.40" class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono focus:border-[#9A4E1C] focus:outline-none">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                        <div class="space-y-1.5">
                            <label for="quote-weight" class="text-xs theme-text-secondary font-medium block">{{ __('Weight (KG)') }}</label>
                            <input id="quote-weight" type="number" step="0.01" min="1" name="total_weight_kg" required value="{{ old('total_weight_kg', '12000') }}" class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono tabular-nums focus:border-[#9A4E1C] focus:outline-none">
                        </div>
                        <div class="space-y-1.5">
                            <label for="quote-volume" class="text-xs theme-text-secondary font-medium block">{{ __('Volume (CBM)') }}</label>
                            <input id="quote-volume" type="number" step="0.01" min="0.01" name="total_volume_cbm" required value="{{ old('total_volume_cbm', '24.0') }}" class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono tabular-nums focus:border-[#9A4E1C] focus:outline-none">
                        </div>
                        <div class="space-y-1.5">
                            <label for="quote-quantity" class="text-xs theme-text-secondary font-medium block">{{ __('Packages') }}</label>
                            <input id="quote-quantity" type="number" min="1" name="quantity" value="{{ old('quantity', '20') }}" class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono tabular-nums focus:border-[#9A4E1C] focus:outline-none">
                        </div>
                        <div class="space-y-1.5">
                            <label for="quote-departure" class="text-xs theme-text-secondary font-medium block">{{ __('Departure Date') }}</label>
                            <input id="quote-departure" type="date" name="desired_departure_date" required value="{{ old('desired_departure_date', now()->addDays(5)->toDateString()) }}" class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono focus:border-[#9A4E1C] focus:outline-none">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="space-y-1.5">
                            <label for="quote-declared-value" class="text-xs theme-text-secondary font-medium block">{{ __('Cargo Declared Value') }}</label>
                            <input id="quote-declared-value" type="number" step="0.01" min="0" name="declared_value" value="{{ old('declared_value', '45000') }}" class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono tabular-nums focus:border-[#9A4E1C] focus:outline-none">
                        </div>
                        <div class="space-y-1.5">
                            <label for="quote-currency" class="text-xs theme-text-secondary font-medium block">{{ __('Billing Currency') }}</label>
                            <select id="quote-currency" name="currency_code" required class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono focus:border-[#9A4E1C] focus:outline-none">
                                @foreach(['USD', 'EUR', 'IDR'] as $curr)
                                    <option value="{{ $curr }}" {{ old('currency_code', $user->preferred_currency === 'IDR' ? 'IDR' : ($user->preferred_currency === 'EUR' ? 'EUR' : 'USD')) === $curr ? 'selected' : '' }}>{{ $curr }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="space-y-1.5">
                            <label for="quote-packaging" class="text-xs theme-text-secondary font-medium block">{{ __('Packaging') }}</label>
                            <input id="quote-packaging" type="text" name="packaging" value="{{ old('packaging', 'ISPM-15 Euro Pallets') }}" class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg theme-input border theme-border focus:border-[#9A4E1C] focus:outline-none">
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-4 pt-1">
                        <label class="flex items-center gap-2 theme-text-primary cursor-pointer">
                            <input id="quote-hazardous" type="checkbox" name="is_hazardous" value="1" {{ old('is_hazardous') ? 'checked' : '' }} class="rounded theme-input border theme-border accent-[#9A4E1C]">
                            <span>{{ __('Dangerous Goods / Hazmat Handling (DG Surcharge)') }}</span>
                        </label>
                    </div>

                    <div class="space-y-1.5">
                        <label for="quote-notes" class="text-xs theme-text-secondary font-medium block">{{ __('Special Instructions (Optional)') }}</label>
                        <textarea id="quote-notes" name="customer_notes" rows="2" placeholder="{{ __('e.g. Customs packing list, temperature log, or consignee contact...') }}" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border focus:border-[#9A4E1C] focus:outline-none"></textarea>
                    </div>

                    <div class="pt-4 border-t theme-border flex flex-wrap items-center justify-between gap-3">
                        <button type="button" id="btn-calculate-tariff" class="min-h-[44px] px-4 py-2.5 rounded-lg theme-card-elevated hover:bg-[#EAE6DD] theme-heading border theme-border font-medium text-xs transition-colors cursor-pointer">
                            {{ __('Calculate Rate Preview') }}
                        </button>
                        <button type="submit" class="min-h-[44px] px-6 py-2.5 rounded-full bg-[#141413] hover:bg-[#9A4E1C] text-[#F3F1EC] font-medium text-xs transition-colors cursor-pointer">
                            {{ __('Submit Quote Request') }}
                        </button>
                    </div>
                </form>
            </x-card>
        </div>

        <!-- Right: Deterministic Tariff Breakdown Panel -->
        <div class="lg:col-span-5 space-y-4">
            <x-card :title="__('Live Tariff Estimate')" :subtitle="__('Deterministic Distance, Chargeable Weight & FX Preview')" class="space-y-4">
                <div id="estimate-loading" class="hidden py-6 text-center text-xs theme-text-muted font-mono">
                    {{ __('Calculating corridor distance and FX conversion...') }}
                </div>

                <div id="estimate-error" role="alert" class="hidden p-3.5 rounded-lg bg-[#FAF0F0] border border-[#9E3B3B]/25 text-[#9E3B3B] text-xs"></div>

                <div id="estimate-empty" class="py-6 text-center text-xs theme-text-muted">
                    {{ __('Select a compatible origin and destination, then click Calculate Rate Preview.') }}
                </div>

                <div id="estimate-result" class="hidden space-y-4 text-xs">
                    <div class="p-4 rounded-lg theme-card-elevated border theme-border flex items-baseline justify-between gap-3">
                        <div>
                            <span class="text-[11px] theme-text-muted block">{{ __('Estimated Total') }}</span>
                            <span id="est-transit" class="text-xs font-mono theme-text-secondary mt-0.5 block"></span>
                        </div>
                        <span id="est-total" class="font-display text-2xl text-[#9A4E1C] tabular-nums"></span>
                    </div>

                    <dl class="space-y-2.5 font-mono text-xs">
                        <div class="flex items-center justify-between py-1.5 border-b theme-border">
                            <dt class="font-sans theme-text-secondary">{{ __('Base Freight') }}</dt>
                            <dd id="est-base" class="theme-heading tabular-nums"></dd>
                        </div>
                        <div class="flex items-center justify-between py-1.5 border-b theme-border">
                            <dt class="font-sans theme-text-secondary">{{ __('Cargo Insurance (0.35%)') }}</dt>
                            <dd id="est-insurance" class="theme-heading tabular-nums"></dd>
                        </div>
                        <div class="flex items-center justify-between py-1.5 border-b theme-border">
                            <dt class="font-sans theme-text-secondary">{{ __('Export Documentation & Customs') }}</dt>
                            <dd id="est-customs" class="theme-heading tabular-nums"></dd>
                        </div>
                        <div class="flex items-center justify-between py-1.5 border-b theme-border">
                            <dt class="font-sans theme-text-secondary">{{ __('Hazmat / DG Surcharge') }}</dt>
                            <dd id="est-hazmat" class="theme-heading tabular-nums"></dd>
                        </div>
                    </dl>

                    <div class="p-3 rounded-lg bg-[#FAF8F4] border border-[#141413]/10 text-[11px] theme-text-secondary space-y-1 font-mono">
                        <div id="est-basis"></div>
                        <div id="est-fx"></div>
                    </div>
                </div>
            </x-card>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modeSelect = document.getElementById('quote-mode');
    const originSelect = document.getElementById('quote-origin');
    const destSelect = document.getElementById('quote-destination');
    const calcBtn = document.getElementById('btn-calculate-tariff');

    const isCompatible = (locType, mode) => {
        if (mode === 'SEA') return ['PORT', 'SEAPORT'].includes(locType);
        if (mode === 'AIR') return locType === 'AIRPORT';
        return true;
    };

    const syncLocationOptions = (preserveSelection = true) => {
        const mode = modeSelect.value;
        [originSelect, destSelect].forEach((select, idx) => {
            let firstValid = null;
            let secondValid = null;
            Array.from(select.options).forEach((opt) => {
                const ok = isCompatible(opt.dataset.locType || '', mode);
                opt.hidden = !ok;
                opt.disabled = !ok;
                if (ok) {
                    if (!firstValid) firstValid = opt.value;
                    else if (!secondValid) secondValid = opt.value;
                }
            });
            const selectedOpt = select.options[select.selectedIndex];
            if (!preserveSelection || !selectedOpt || selectedOpt.disabled) {
                select.value = idx === 1 && secondValid ? secondValid : (firstValid || '');
            }
        });
    };

    const formatMoney = (amount, currency) => {
        const decimals = currency === 'IDR' ? 0 : 2;
        return Number(amount).toLocaleString('en-US', {
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals,
        }) + ' ' + currency;
    };

    const runEstimate = async () => {
        const loading = document.getElementById('estimate-loading');
        const errBox = document.getElementById('estimate-error');
        const emptyBox = document.getElementById('estimate-empty');
        const resBox = document.getElementById('estimate-result');

        loading.classList.remove('hidden');
        errBox.classList.add('hidden');
        emptyBox.classList.add('hidden');

        try {
            const response = await fetch(@json(route('quotes.estimate')), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({
                    transport_mode: modeSelect.value,
                    origin_location_id: originSelect.value,
                    destination_location_id: destSelect.value,
                    cargo_type: document.getElementById('quote-cargo-type').value,
                    total_weight_kg: document.getElementById('quote-weight').value,
                    total_volume_cbm: document.getElementById('quote-volume').value,
                    declared_value: document.getElementById('quote-declared-value').value,
                    currency_code: document.getElementById('quote-currency').value,
                    is_hazardous: document.getElementById('quote-hazardous').checked,
                }),
            });

            const json = await response.json();
            if (!response.ok) {
                const msg = json.message || Object.values(json.errors || {})[0]?.[0] || 'Unable to calculate tariff.';
                throw new Error(msg);
            }

            const d = json.data;
            const c = d.currency_code;
            document.getElementById('est-total').textContent = formatMoney(d.total_amount, c);
            document.getElementById('est-transit').textContent = `${d.distance_km} km | Est. ${d.estimated_transit_days} days`;
            document.getElementById('est-base').textContent = formatMoney(d.base_freight_amount, c);
            document.getElementById('est-insurance').textContent = formatMoney(d.insurance_amount, c);
            document.getElementById('est-customs').textContent = formatMoney(d.customs_handling_amount, c);
            document.getElementById('est-hazmat').textContent = formatMoney(d.hazmat_surcharge_amount, c);
            document.getElementById('est-basis').textContent = d.tariff_breakdown?.chargeable_basis || '';
            document.getElementById('est-fx').textContent = `FX: ${d.tariff_breakdown?.fx_source || 'Direct'} (rate ${d.tariff_breakdown?.fx_rate_from_usd || 1})`;

            resBox.classList.remove('hidden');
        } catch (err) {
            resBox.classList.add('hidden');
            errBox.textContent = err.message;
            errBox.classList.remove('hidden');
        } finally {
            loading.classList.add('hidden');
        }
    };

    const selectLocationByCode = (selectEl, preferredCodes) => {
        for (const code of preferredCodes) {
            const match = Array.from(selectEl.options).find(
                (opt) => !opt.disabled && opt.dataset.locCode === code
            );
            if (match) {
                selectEl.value = match.value;
                return;
            }
        }
    };

    document.querySelectorAll('.preset-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            const p = btn.dataset.preset;
            if (p === 'sea_fcl') {
                modeSelect.value = 'SEA';
                syncLocationOptions(false);
                selectLocationByCode(originSelect, ['IDJKT', 'IDBLW', 'SGSIN']);
                selectLocationByCode(destSelect, ['NLRTM', 'DEHAM', 'USNYC']);
                document.getElementById('quote-cargo-type').value = 'FCL';
                document.getElementById('quote-commodity').value = 'Palletized Power Inverters & Control Units (20ft FCL)';
                document.getElementById('quote-hs-code').value = '8504.40';
                document.getElementById('quote-weight').value = '12500';
                document.getElementById('quote-volume').value = '28.0';
                document.getElementById('quote-declared-value').value = '94000';
                document.getElementById('quote-hazardous').checked = false;
            } else if (p === 'air_hazmat') {
                modeSelect.value = 'AIR';
                syncLocationOptions(false);
                selectLocationByCode(originSelect, ['CGK', 'KNO', 'SIN']);
                selectLocationByCode(destSelect, ['CDG', 'AMS', 'JFK']);
                document.getElementById('quote-cargo-type').value = 'AIR_FREIGHT';
                document.getElementById('quote-commodity').value = 'Temperature-Controlled Diagnostic Reagents (ULD)';
                document.getElementById('quote-hs-code').value = '3002.15';
                document.getElementById('quote-weight').value = '960';
                document.getElementById('quote-volume').value = '3.4';
                document.getElementById('quote-declared-value').value = '78500';
                document.getElementById('quote-hazardous').checked = true;
            } else {
                modeSelect.value = 'ROAD';
                syncLocationOptions(false);
                selectLocationByCode(originSelect, ['DEP-MES', 'DEP-ACE', 'DEP-RTM']);
                selectLocationByCode(destSelect, ['IDBLW', 'KNO', 'BRD-VEN']);
                document.getElementById('quote-cargo-type').value = 'FTL';
                document.getElementById('quote-commodity').value = 'Precision CNC Spindle & Servo Assemblies';
                document.getElementById('quote-hs-code').value = '8466.93';
                document.getElementById('quote-weight').value = '8400';
                document.getElementById('quote-volume').value = '22.0';
                document.getElementById('quote-declared-value').value = '52000';
                document.getElementById('quote-hazardous').checked = false;
            }
            runEstimate();
        });
    });

    modeSelect.addEventListener('change', () => {
        syncLocationOptions(false);
        runEstimate();
    });

    calcBtn.addEventListener('click', runEstimate);
    syncLocationOptions(true);
    runEstimate();
});
</script>
@endsection
