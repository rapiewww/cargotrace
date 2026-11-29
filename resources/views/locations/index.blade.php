@extends('layouts.app')

@section('content')
<div class="px-4 sm:px-6 lg:px-8 py-8 space-y-6 max-w-[1600px] mx-auto">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight theme-heading font-sans">
                    {{ __('Global Locations & Checkpoints') }}
                </h1>
                <span class="text-xs px-2.5 py-0.5 rounded-full bg-cyan-500/10 text-cyan-700 dark:text-cyan-400 border border-cyan-500/20 font-mono">
                    {{ __('Location Network (:count)', ['count' => count($locations)]) }}
                </span>
            </div>
            <p class="text-xs sm:text-sm theme-text-secondary mt-1">
                {{ __('Seaports (UN/LOCODE), airports (IATA), and depots or borders (internal codes) with coordinates and local weather.') }}
            </p>
        </div>

        @if(auth()->user()->role === 'admin')
            <button type="button" onclick="document.getElementById('add-location-modal').classList.remove('hidden')" class="px-4 py-2.5 rounded-xl bg-gradient-to-r from-amber-400 via-orange-400 to-amber-500 hover:from-amber-300 hover:to-orange-400 text-slate-950 font-bold text-xs flex items-center gap-1.5 transition-all duration-200 hover:scale-[1.02] active:scale-[0.98] shadow-lg shadow-amber-500/20 cursor-pointer">
                <svg class="w-4 h-4 text-slate-950" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                {{ __('Register Location') }}
            </button>
        @endif
    </div>

    @if($errors->any())
        <div role="alert" class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-700 dark:text-rose-300 text-xs space-y-1">
            <div class="font-bold">{{ __('Please correct the following:') }}</div>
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
            <x-card class="flex flex-col justify-between space-y-4 hover:border-cyan-500/40 transition-all duration-200 hover:scale-[1.01]">
                <div class="space-y-3">
                    <div class="flex items-start justify-between">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-mono font-bold text-amber-700 dark:text-amber-400">{{ $loc->display_code }}</span>
                                <span class="text-[10px] theme-text-muted font-sans">{{ $loc->code_type_label }}</span>
                            </div>
                            <h3 class="text-base font-bold theme-heading leading-tight mt-0.5 tracking-tight">{{ $loc->name }}</h3>
                            <span class="text-xs theme-text-secondary">{{ $loc->city }}, {{ $loc->country }}</span>
                        </div>
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase font-mono bg-blue-500/15 text-blue-700 dark:text-blue-300 border border-blue-500/30">
                            {{ $loc->type }}
                        </span>
                    </div>

                    <!-- Weather & Currency Snapshot -->
                    <div class="p-3 rounded-xl theme-card-elevated border theme-border space-y-2 text-xs">
                        <div class="flex items-center justify-between theme-text-secondary text-[11px] font-mono">
                            <span>{{ __('Currency:') }} <strong class="theme-heading">{{ $loc->currency_code }}</strong></span>
                            <span>{{ __('TZ:') }} <strong class="theme-text-primary">{{ $loc->timezone }}</strong></span>
                        </div>
                        <div class="flex items-center justify-between text-[11px] pt-1.5 border-t theme-border font-mono">
                            <span class="theme-text-muted">GPS: {{ number_format($loc->latitude, 2) }}, {{ number_format($loc->longitude, 2) }}</span>
                            <a href="{{ route('dashboard') }}" class="text-cyan-700 dark:text-cyan-400 hover:underline">{{ __('View Map') }}</a>
                        </div>
                    </div>
                </div>

                <div class="pt-3 border-t theme-border flex items-center justify-between text-xs font-mono">
                    <span class="uppercase text-[10px] tracking-wider theme-text-muted font-semibold">{{ __('Origin Manifests') }}</span>
                    <span class="font-bold theme-heading text-sm">{{ $loc->origin_shipments_count ?? 0 }}</span>
                </div>
            </x-card>
        @endforeach
    </div>
</div>

<!-- Add Location Modal -->
<div id="add-location-modal" role="dialog" aria-modal="true" aria-labelledby="add-location-modal-title" class="hidden fixed inset-0 z-50 bg-slate-950/60 dark:bg-black/80 backdrop-blur-md flex items-center justify-center p-4">
    <div class="theme-card border theme-border rounded-2xl max-w-md w-full p-6 shadow-2xl relative space-y-4">
        <div class="flex items-center justify-between border-b theme-border pb-3">
            <h3 id="add-location-modal-title" class="text-base font-bold theme-heading tracking-tight">{{ __('Register Location') }}</h3>
            <button type="button" onclick="document.getElementById('add-location-modal').classList.add('hidden')" class="theme-text-muted hover:theme-heading text-xl leading-none cursor-pointer" aria-label="{{ __('Close modal') }}">&times;</button>
        </div>

        <form action="{{ route('operations.locations.store') }}" method="POST" class="space-y-4 text-xs">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <div class="space-y-1.5">
                    <label for="loc-unlocode" class="uppercase text-[10px] tracking-wider theme-text-muted font-semibold block">{{ __('Location Code') }} *</label>
                    <input id="loc-unlocode" type="text" name="unlocode" value="{{ old('unlocode') }}" required placeholder="IDJKT / CGK / DEP-MES" class="w-full px-3.5 py-2.5 rounded-xl theme-input border font-mono uppercase focus:ring-1 focus:ring-cyan-500">
                </div>
                <div class="space-y-1.5">
                    <label for="loc-type" class="uppercase text-[10px] tracking-wider theme-text-muted font-semibold block">{{ __('Location Type') }} *</label>
                    <select id="loc-type" name="type" required class="w-full px-3.5 py-2.5 rounded-xl theme-input border focus:ring-1 focus:ring-cyan-500 font-mono">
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
                <label for="loc-name" class="uppercase text-[10px] tracking-wider theme-text-muted font-semibold block">{{ __('Location Name') }} *</label>
                <input id="loc-name" type="text" name="name" value="{{ old('name') }}" required placeholder="Port of Tanjung Priok / Kualanamu Airport / Medan Depot" class="w-full px-3.5 py-2.5 rounded-xl theme-input border focus:ring-1 focus:ring-cyan-500">
            </div>

            <div class="grid grid-cols-3 gap-3">
                <div class="space-y-1.5">
                    <label for="loc-city" class="uppercase text-[10px] tracking-wider theme-text-muted font-semibold block">{{ __('City') }} *</label>
                    <input id="loc-city" type="text" name="city" value="{{ old('city') }}" required placeholder="Jakarta" class="w-full px-3.5 py-2.5 rounded-xl theme-input border focus:ring-1 focus:ring-cyan-500">
                </div>
                <div class="space-y-1.5">
                    <label for="loc-country" class="uppercase text-[10px] tracking-wider theme-text-muted font-semibold block">{{ __('Country') }} *</label>
                    <input id="loc-country" type="text" name="country" value="{{ old('country') }}" required placeholder="Indonesia" class="w-full px-3.5 py-2.5 rounded-xl theme-input border focus:ring-1 focus:ring-cyan-500">
                </div>
                <div class="space-y-1.5">
                    <label for="loc-country-code" class="uppercase text-[10px] tracking-wider theme-text-muted font-semibold block">{{ __('Code (2L)') }} *</label>
                    <input id="loc-country-code" type="text" name="country_code" value="{{ old('country_code') }}" required maxlength="2" minlength="2" placeholder="ID" class="w-full px-3.5 py-2.5 rounded-xl theme-input border font-mono uppercase focus:ring-1 focus:ring-cyan-500">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div class="space-y-1.5">
                    <label for="loc-latitude" class="uppercase text-[10px] tracking-wider theme-text-muted font-semibold block">{{ __('Latitude') }} *</label>
                    <input id="loc-latitude" type="number" step="0.000001" name="latitude" value="{{ old('latitude') }}" required placeholder="-6.1018" class="w-full px-3.5 py-2.5 rounded-xl theme-input border font-mono focus:ring-1 focus:ring-cyan-500">
                </div>
                <div class="space-y-1.5">
                    <label for="loc-longitude" class="uppercase text-[10px] tracking-wider theme-text-muted font-semibold block">{{ __('Longitude') }} *</label>
                    <input id="loc-longitude" type="number" step="0.000001" name="longitude" value="{{ old('longitude') }}" required placeholder="106.8833" class="w-full px-3.5 py-2.5 rounded-xl theme-input border font-mono focus:ring-1 focus:ring-cyan-500">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div class="space-y-1.5">
                    <label for="loc-timezone" class="uppercase text-[10px] tracking-wider theme-text-muted font-semibold block">{{ __('Timezone') }}</label>
                    <input id="loc-timezone" type="text" name="timezone" value="{{ old('timezone') }}" placeholder="Asia/Jakarta" class="w-full px-3.5 py-2.5 rounded-xl theme-input border font-mono focus:ring-1 focus:ring-cyan-500">
                </div>
                <div class="space-y-1.5">
                    <label for="loc-currency-code" class="uppercase text-[10px] tracking-wider theme-text-muted font-semibold block">{{ __('Currency Code') }} *</label>
                    <input id="loc-currency-code" type="text" name="currency_code" value="{{ old('currency_code', 'USD') }}" required maxlength="3" minlength="3" placeholder="IDR" class="w-full px-3.5 py-2.5 rounded-xl theme-input border font-mono uppercase focus:ring-1 focus:ring-cyan-500">
                </div>
            </div>

            <div class="pt-2 flex justify-end space-x-3">
                <button type="button" onclick="document.getElementById('add-location-modal').classList.add('hidden')" class="px-4 py-2 rounded-xl theme-text-muted hover:theme-heading border theme-border font-semibold cursor-pointer">
                    {{ __('Cancel') }}
                </button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-white font-bold transition cursor-pointer">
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
