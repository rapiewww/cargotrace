@extends('layouts.app')

@section('content')
<div class="px-4 sm:px-6 lg:px-8 py-8 space-y-6 max-w-[1600px] mx-auto">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="font-display text-2xl sm:text-3xl font-normal tracking-[-0.02em] theme-heading">
                    {{ __('Global Locations & Checkpoints') }}
                </h1>
                <span class="text-xs px-2.5 py-0.5 rounded-full bg-[#FAF8F4] text-[#4A4843] border border-[#141413]/14 font-mono">
                    {{ __('Location Network (:count)', ['count' => count($locations)]) }}
                </span>
            </div>
            <p class="text-xs sm:text-sm theme-text-secondary mt-1">
                {{ __('Seaports (UN/LOCODE), airports (IATA), and depots or borders (internal codes) with coordinates and local weather.') }}
            </p>
        </div>

        @if(auth()->user()->role === 'admin')
            <button type="button" onclick="document.getElementById('add-location-modal').classList.remove('hidden')" class="px-4 py-2 rounded-full bg-[#141413] hover:bg-[#9A4E1C] text-[#F3F1EC] font-medium text-xs inline-flex items-center gap-1.5 transition-colors cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                {{ __('Register Location') }}
            </button>
        @endif
    </div>

    @if($errors->any())
        <div role="alert" class="p-4 rounded-xl bg-[#FAF0F0] border border-[#9E3B3B]/25 text-[#9E3B3B] text-xs space-y-1">
            <div class="font-medium">{{ __('Please correct the following:') }}</div>
            <ul class="list-disc list-inside">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Locations Grid Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        @foreach($locations as $loc)
            <x-card class="flex flex-col justify-between space-y-4 hover:border-[#9A4E1C]/40 transition-colors">
                <div class="space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-mono font-medium text-[#9A4E1C]">{{ $loc->display_code }}</span>
                                <span class="text-[10px] theme-text-muted font-sans">{{ $loc->code_type_label }}</span>
                            </div>
                            <h3 class="font-display text-base font-normal theme-heading leading-tight mt-0.5 tracking-[-0.015em]">{{ $loc->name }}</h3>
                            <span class="text-xs theme-text-secondary">{{ $loc->city }}, {{ $loc->country }}</span>
                        </div>
                        <span class="px-2 py-0.5 rounded text-[10px] font-medium uppercase font-mono bg-[#FAF8F4] text-[#4A4843] border border-[#141413]/14 shrink-0">
                            {{ $loc->type }}
                        </span>
                    </div>

                    <!-- Weather & Currency Snapshot -->
                    <div class="p-3 rounded-lg theme-card-elevated border theme-border space-y-2 text-xs">
                        <div class="flex items-center justify-between theme-text-secondary text-[11px] font-mono">
                            <span>{{ __('Currency:') }} <strong class="theme-heading font-medium">{{ $loc->currency_code }}</strong></span>
                            <span>{{ __('TZ:') }} <strong class="theme-text-primary font-medium">{{ $loc->timezone }}</strong></span>
                        </div>
                        <div class="flex items-center justify-between text-[11px] pt-1.5 border-t theme-border font-mono">
                            <span class="theme-text-muted">GPS: {{ number_format($loc->latitude, 2) }}, {{ number_format($loc->longitude, 2) }}</span>
                            <a href="{{ route('dashboard') }}" class="text-[#9A4E1C] hover:underline">{{ __('View Map') }}</a>
                        </div>
                    </div>
                </div>

                <div class="pt-3 border-t theme-border flex items-center justify-between text-xs font-mono">
                    <span class="text-[11px] font-sans theme-text-muted font-medium">{{ __('Origin Manifests') }}</span>
                    <span class="font-medium theme-heading text-sm tabular-nums">{{ $loc->origin_shipments_count ?? 0 }}</span>
                </div>
            </x-card>
        @endforeach
    </div>
</div>

<!-- Add Location Modal -->
<div id="add-location-modal" role="dialog" aria-modal="true" aria-labelledby="add-location-modal-title" class="hidden fixed inset-0 z-50 bg-[#141413]/55 backdrop-blur-[2px] flex items-center justify-center p-4">
    <div class="theme-card border theme-border rounded-xl max-w-md w-full p-6 shadow-[0_16px_40px_-12px_rgba(20,20,19,0.22)] relative space-y-4">
        <div class="flex items-center justify-between border-b theme-border pb-3">
            <h3 id="add-location-modal-title" class="font-display text-lg font-normal theme-heading tracking-[-0.015em]">{{ __('Register Location') }}</h3>
            <button type="button" onclick="document.getElementById('add-location-modal').classList.add('hidden')" class="theme-text-muted hover:theme-heading text-xl leading-none p-1 rounded-lg hover:bg-[#EAE6DD] transition-colors cursor-pointer" aria-label="{{ __('Close modal') }}">&times;</button>
        </div>

        <form action="{{ route('operations.locations.store') }}" method="POST" class="space-y-4 text-xs">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <div class="space-y-1.5">
                    <label for="loc-unlocode" class="text-xs theme-text-secondary font-medium block">{{ __('Location Code') }} <span class="text-[#9A4E1C]">*</span></label>
                    <input id="loc-unlocode" type="text" name="unlocode" value="{{ old('unlocode') }}" required placeholder="IDJKT / CGK / DEP-MES" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono uppercase focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
                </div>
                <div class="space-y-1.5">
                    <label for="loc-type" class="text-xs theme-text-secondary font-medium block">{{ __('Location Type') }} <span class="text-[#9A4E1C]">*</span></label>
                    <select id="loc-type" name="type" required class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none font-mono">
                        <option value="PORT" {{ old('type', 'PORT') === 'PORT' ? 'selected' : '' }}>{{ __('PORT (Seaport)') }}</option>
                        <option value="AIRPORT" {{ old('type') === 'AIRPORT' ? 'selected' : '' }}>{{ __('AIRPORT') }}</option>
                        <option value="DEPOT" {{ old('type') === 'DEPOT' ? 'selected' : '' }}>{{ __('DEPOT') }}</option>
                        <option value="WAREHOUSE" {{ old('type') === 'WAREHOUSE' ? 'selected' : '' }}>{{ __('WAREHOUSE') }}</option>
                        <option value="BORDER" {{ old('type') === 'BORDER' ? 'selected' : '' }}>{{ __('BORDER') }}</option>
                        <option value="HUB" {{ old('type') === 'HUB' ? 'selected' : '' }}>{{ __('HUB (Distribution)') }}</option>
                        <option value="CUSTOMS" {{ old('type') === 'CUSTOMS' ? 'selected' : '' }}>{{ __('CUSTOMS') }}</option>
                    </select>
                </div>
            </div>

            <div class="space-y-1.5">
                <label for="loc-name" class="text-xs theme-text-secondary font-medium block">{{ __('Location Name') }} <span class="text-[#9A4E1C]">*</span></label>
                <input id="loc-name" type="text" name="name" value="{{ old('name') }}" required placeholder="Port of Tanjung Priok / Kualanamu Airport / Medan Depot" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
            </div>

            <div class="grid grid-cols-3 gap-3">
                <div class="space-y-1.5">
                    <label for="loc-city" class="text-xs theme-text-secondary font-medium block">{{ __('City') }} <span class="text-[#9A4E1C]">*</span></label>
                    <input id="loc-city" type="text" name="city" value="{{ old('city') }}" required placeholder="Jakarta" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
                </div>
                <div class="space-y-1.5">
                    <label for="loc-country" class="text-xs theme-text-secondary font-medium block">{{ __('Country') }} <span class="text-[#9A4E1C]">*</span></label>
                    <input id="loc-country" type="text" name="country" value="{{ old('country') }}" required placeholder="Indonesia" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
                </div>
                <div class="space-y-1.5">
                    <label for="loc-country-code" class="text-xs theme-text-secondary font-medium block">{{ __('Code (2L)') }} <span class="text-[#9A4E1C]">*</span></label>
                    <input id="loc-country-code" type="text" name="country_code" value="{{ old('country_code') }}" required maxlength="2" minlength="2" placeholder="ID" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono uppercase focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div class="space-y-1.5">
                    <label for="loc-latitude" class="text-xs theme-text-secondary font-medium block">{{ __('Latitude') }} <span class="text-[#9A4E1C]">*</span></label>
                    <input id="loc-latitude" type="number" step="0.000001" name="latitude" value="{{ old('latitude') }}" required placeholder="-6.1018" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
                </div>
                <div class="space-y-1.5">
                    <label for="loc-longitude" class="text-xs theme-text-secondary font-medium block">{{ __('Longitude') }} <span class="text-[#9A4E1C]">*</span></label>
                    <input id="loc-longitude" type="number" step="0.000001" name="longitude" value="{{ old('longitude') }}" required placeholder="106.8833" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div class="space-y-1.5">
                    <label for="loc-timezone" class="text-xs theme-text-secondary font-medium block">{{ __('Timezone') }}</label>
                    <input id="loc-timezone" type="text" name="timezone" value="{{ old('timezone') }}" placeholder="Asia/Jakarta" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
                </div>
                <div class="space-y-1.5">
                    <label for="loc-currency-code" class="text-xs theme-text-secondary font-medium block">{{ __('Currency Code') }} <span class="text-[#9A4E1C]">*</span></label>
                    <input id="loc-currency-code" type="text" name="currency_code" value="{{ old('currency_code', 'USD') }}" required maxlength="3" minlength="3" placeholder="IDR" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono uppercase focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
                </div>
            </div>

            <div class="pt-2 flex justify-end space-x-3">
                <button type="button" onclick="document.getElementById('add-location-modal').classList.add('hidden')" class="px-4 py-2 rounded-lg theme-text-secondary hover:theme-heading hover:bg-[#EAE6DD] border theme-border font-medium transition-colors cursor-pointer">
                    {{ __('Cancel') }}
                </button>
                <button type="submit" class="px-5 py-2 rounded-lg bg-[#141413] hover:bg-[#9A4E1C] text-[#F3F1EC] font-medium transition-colors cursor-pointer">
                    {{ __('Save Location') }}
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            document.getElementById('add-location-modal')?.classList.add('hidden');
        }
    });
</script>
@endpush
