@extends('layouts.app')

@section('content')
<div class="p-6 sm:p-8 space-y-8 max-w-[1600px] mx-auto">
    <!-- Header with Location Selector & Attribution -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-6 border-b theme-border">
        <div>
            <div class="flex flex-wrap items-center gap-2.5">
                <span class="text-xs font-mono font-medium text-[#9A4E1C] px-2.5 py-0.5 rounded-full bg-[#EAE6DD]/80 border border-[#9A4E1C]/20">
                    Open-Meteo {{ $selectedPort['is_seaport'] ? __('& Marine API') : __('Weather API') }}
                </span>
                <x-data-source-badge :source="$currentWeather['data_source'] ?? 'live'" />
                <span class="text-xs px-2.5 py-0.5 rounded-full bg-[#FAF8F4] theme-text-secondary border theme-border">
                    {{ __('context only, not a delay prediction') }}
                </span>
                @if(isset($currentWeather['recorded_at']) && $currentWeather['recorded_at'])
                    <span class="text-xs theme-text-muted font-mono">
                        {{ __('Updated :time', ['time' => \Carbon\Carbon::parse($currentWeather['recorded_at'])->format('M d, H:i')]) }}
                    </span>
                @endif
            </div>
            <h1 class="font-display text-2xl sm:text-3xl font-normal theme-heading tracking-[-0.02em] mt-2">
                {{ __('Location Weather') }}
            </h1>
            <p class="text-xs sm:text-sm theme-text-secondary mt-1">
                {{ __('Atmospheric observations across seaports, airports, and inland depots. Marine wave metrics are displayed for seaports only.') }}
            </p>
        </div>

        <!-- Searchable Location Switcher (Seaports, Airports by IATA, Depots) -->
        <div class="flex flex-col sm:flex-row items-start sm:items-center gap-3">
            <div class="relative w-full sm:w-80">
                <div class="flex items-center gap-2">
                    <label for="location-filter-input" class="sr-only">{{ __('Search location') }}</label>
                    <div class="relative w-full">
                        <input
                            type="text"
                            id="location-filter-input"
                            placeholder="{{ __('Filter ports, airports, or depots...') }}"
                            class="w-full pl-8 pr-3 py-2 rounded-lg theme-input border theme-border text-xs focus:outline-none focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30"
                        />
                        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 theme-text-muted">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        </div>
                    </div>
                </div>

                <label for="location-selector" class="sr-only">{{ __('Select location') }}</label>
                <select
                    id="location-selector"
                    onchange="window.location.href = '?location=' + encodeURIComponent(this.value)"
                    class="mt-2 w-full pl-3 pr-8 py-2 rounded-lg theme-input border theme-border text-xs font-medium focus:outline-none focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 appearance-none cursor-pointer"
                >
                    @if($activeRoutePorts->isNotEmpty())
                        <optgroup label="{{ __('Locations on active routes') }}">
                            @foreach($activeRoutePorts as $p)
                                <option value="{{ $p->id }}" {{ (string)$p->id === (string)$selectedPort['id'] ? 'selected' : '' }}>
                                    {{ $p->display_code }} ({{ __($p->facility_kind_title) }}) - {{ $p->name }}
                                </option>
                            @endforeach
                        </optgroup>
                    @endif

                    @if($seaports->isNotEmpty())
                        <optgroup label="{{ __('Seaports (UN/LOCODE)') }}">
                            @foreach($seaports as $p)
                                <option value="{{ $p->id }}" {{ (string)$p->id === (string)$selectedPort['id'] ? 'selected' : '' }}>
                                    {{ $p->display_code }} - {{ $p->name }}
                                </option>
                            @endforeach
                        </optgroup>
                    @endif

                    @if($airports->isNotEmpty())
                        <optgroup label="{{ __('Airports (IATA)') }}">
                            @foreach($airports as $p)
                                <option value="{{ $p->id }}" {{ (string)$p->id === (string)$selectedPort['id'] ? 'selected' : '' }}>
                                    {{ $p->display_code }} - {{ $p->name }}
                                </option>
                            @endforeach
                        </optgroup>
                    @endif

                    @if($depots->isNotEmpty())
                        <optgroup label="{{ __('Depots & checkpoints') }}">
                            @foreach($depots as $p)
                                <option value="{{ $p->id }}" {{ (string)$p->id === (string)$selectedPort['id'] ? 'selected' : '' }}>
                                    {{ $p->display_code }} - {{ $p->name }}
                                </option>
                            @endforeach
                        </optgroup>
                    @endif
                </select>
            </div>
        </div>
    </div>

    <!-- Main Meteorological Observation Hero -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left: Primary Atmospheric Status Card -->
        <div class="lg:col-span-2 p-6 sm:p-8 rounded-xl theme-card border theme-border space-y-6 relative overflow-hidden transition-colors duration-200">
            <!-- Location Header -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b theme-border">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xs font-medium text-[#9A4E1C]">
                            {{ __($selectedPort['facility_title']) }} &bull; {{ $selectedPort['code_type'] ?? __('Code') }}: <span class="font-mono">{{ $selectedPort['code'] ?? $selectedPort['unlocode'] }}</span>
                        </span>
                        @if($selectedPort['is_active_route'])
                            <span class="text-[10px] font-mono font-medium px-2 py-0.5 rounded-full bg-[#FBF4EC] text-[#9A4E1C] border border-[#B06A2B]/25">
                                {{ __('Active route corridor') }}
                            </span>
                        @endif
                    </div>
                    <h2 class="font-display text-xl sm:text-2xl font-normal theme-heading tracking-[-0.02em] mt-1">
                        {{ $selectedPort['name'] }}
                    </h2>
                    <span class="text-xs theme-text-secondary">
                        {{ $selectedPort['city'] }}, {{ $selectedPort['country'] }} &bull; <span class="font-mono">{{ __('Coordinates:') }} {{ number_format($selectedPort['latitude'], 4) }}°, {{ number_format($selectedPort['longitude'], 4) }}°</span>
                    </span>
                </div>

                <div class="flex items-center gap-3">
                    <div class="text-left sm:text-right">
                        <span class="font-display text-4xl sm:text-5xl font-normal theme-heading tabular-nums">
                            {{ $currentWeather['temperature_c'] }}°C
                        </span>
                        <span class="text-xs font-medium text-[#9A4E1C] block mt-0.5">
                            {{ $currentWeather['condition'] }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Temperature Arc & Atmospheric Summary -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-center">
                <div class="sm:col-span-2 relative h-32 flex items-center justify-center p-2 rounded-xl theme-card-elevated border theme-border">
                    <svg class="w-full h-full max-h-28" viewBox="0 0 280 90" aria-hidden="true">
                        <path d="M 20,80 Q 140,10 260,80" fill="none" stroke="#8E897F" stroke-width="1.5" stroke-dasharray="4,4" opacity="0.6"/>
                        <circle cx="140" cy="30" r="10" fill="#B06A2B" />
                        <circle cx="140" cy="30" r="16" fill="none" stroke="#B06A2B" stroke-width="1.2" stroke-dasharray="2,2" opacity="0.7" />
                        <text x="140" y="70" text-anchor="middle" font-size="11" font-weight="500" fill="currentColor" class="theme-text-primary">
                            {{ round($currentWeather['temperature_c']) }}°C {{ __('Local Temperature') }}
                        </text>
                    </svg>
                    <span class="absolute bottom-2 left-4 text-[10px] font-mono theme-text-muted">{{ __('Observation Time:') }} {{ Carbon\Carbon::parse($currentWeather['recorded_at'])->format('H:i') }} UTC</span>
                    <span class="absolute bottom-2 right-4 text-[10px] font-mono theme-text-muted">{{ __('Open-Meteo Sync') }}</span>
                </div>

                <div class="p-4 rounded-xl theme-card-elevated border theme-border space-y-2">
                    <div class="text-xs theme-text-secondary">{{ __('Apparent Temp') }}</div>
                    <div class="font-display text-2xl font-normal theme-heading tabular-nums">{{ $currentWeather['feels_like_c'] ?? $currentWeather['temperature_c'] }}°C</div>
                    <div class="text-[11px] theme-text-muted pt-1 border-t theme-border">
                        {{ __('Relative Humidity:') }} <b class="theme-text-primary font-mono font-medium">{{ $currentWeather['humidity'] }}%</b>
                    </div>
                </div>
            </div>

            @if($selectedPort['is_seaport'] && $craneStatus)
                <!-- Ship-to-Shore (STS) Quay Crane Advisory (Seaports only) -->
                <div class="p-4 rounded-xl theme-card-elevated border theme-border space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-xs font-medium theme-heading">
                                {{ __('Ship-to-Shore (STS) Quay Crane Advisory') }}
                            </span>
                            <span class="text-[10px] font-mono font-medium px-2 py-0.5 rounded bg-[#EAE6DD] theme-text-secondary">
                                {{ $craneStatus['basis'] }}
                            </span>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-mono font-medium uppercase border
                            {{ $craneStatus['color'] === 'emerald' ? 'bg-[#EEF4F0] text-[#3D6B52] border-[#3D6B52]/20' : ($craneStatus['color'] === 'amber' ? 'bg-[#FBF4EC] text-[#9A4E1C] border-[#B06A2B]/25' : 'bg-[#FAF0F0] text-[#9E3B3B] border-[#9E3B3B]/25') }}">
                            {{ $craneStatus['status'] }}
                        </span>
                    </div>
                    <p class="text-xs theme-text-secondary leading-relaxed">
                        {{ $craneStatus['note'] }}
                    </p>
                </div>
            @else
                <div class="p-4 rounded-xl theme-card-elevated border theme-border flex flex-wrap items-center justify-between gap-2 text-xs">
                    <span class="font-medium theme-heading">
                        {{ __(':facility conditions summary', ['facility' => __($selectedPort['facility_title'])]) }}
                    </span>
                    <span class="theme-text-secondary">
                        {{ __('Showing temperature, wind, rain, and visibility for this :kind (context only, not a delay prediction).', ['kind' => __($selectedPort['facility_kind'])]) }}
                    </span>
                </div>
            @endif
        </div>

        <!-- Right: Operational Observations -->
        <div class="space-y-4">
            <!-- Card 1: Wind Speed (with Beaufort & Crane Load for Seaports only) -->
            <div class="p-5 rounded-xl theme-card border theme-border space-y-3 transition-colors duration-200">
                <div class="flex items-center justify-between pb-2 border-b theme-border">
                    <div class="space-y-0.5">
                        <span class="text-xs font-medium theme-heading block">{{ __('Wind speed') }}</span>
                        <span class="text-[10px] theme-text-muted">{{ $selectedPort['is_seaport'] && $beaufort ? $beaufort['basis'] : __('Open-Meteo 10m wind') }}</span>
                    </div>
                    @if($selectedPort['is_seaport'] && $beaufort)
                        <span class="text-xs font-mono font-medium px-2 py-0.5 rounded bg-[#FAF8F4] text-[#9A4E1C] border border-[#141413]/14">
                            {{ __('Beaufort Force :force', ['force' => $beaufort['force']]) }}
                        </span>
                    @endif
                </div>
                <div class="flex items-center justify-between">
                    <div>
                        <span class="font-display text-3xl font-normal theme-heading tabular-nums">
                            {{ $currentWeather['wind_kph'] }}
                        </span>
                        <span class="text-xs theme-text-secondary ml-1">km/h</span>
                    </div>
                    @if($selectedPort['is_seaport'] && $beaufort)
                        <span class="text-xs font-medium theme-text-primary text-right">
                            {{ $beaufort['desc'] }}
                        </span>
                    @endif
                </div>

                @if($selectedPort['is_seaport'])
                    @php
                        $craneLimit = (float) config('cargotrace.weather.crane_thresholds.suspended_kph', 40.0);
                        $windPct = min(100, round(($currentWeather['wind_kph'] / $craneLimit) * 100));
                    @endphp
                    <div class="space-y-1">
                        <div class="flex justify-between text-[10px] theme-text-muted font-mono">
                            <span>{{ __('Crane operational load') }}</span>
                            <span>{{ __(':pct% of :limit km/h suspension limit', ['pct' => $windPct, 'limit' => $craneLimit]) }}</span>
                        </div>
                        <div class="w-full h-1.5 rounded-full bg-[#EAE6DD] overflow-hidden">
                            <div class="h-full rounded-full transition-all duration-500 {{ $windPct < 70 ? 'bg-[#3D6B52]' : ($windPct < 100 ? 'bg-[#B06A2B]' : 'bg-[#9E3B3B]') }}" style="width: {{ $windPct }}%"></div>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Card 2: Rain & Precipitation -->
            <div class="p-5 rounded-xl theme-card border theme-border space-y-3 transition-colors duration-200">
                <div class="flex items-center justify-between pb-2 border-b theme-border">
                    <span class="text-xs font-medium theme-heading">{{ __('Rain & precipitation') }}</span>
                    <span class="text-xs font-mono text-[#9A4E1C]">{{ __('Atmospheric') }}</span>
                </div>
                <div class="flex items-center justify-between">
                    <div>
                        <span class="font-display text-2xl font-normal theme-heading tabular-nums">
                            {{ number_format((float) ($currentWeather['rain_mm'] ?? 0), 1) }}
                        </span>
                        <span class="text-xs theme-text-secondary ml-1">mm</span>
                    </div>
                    <span class="text-xs font-medium theme-text-secondary">
                        @if(isset($forecast['days'][0]['precip_prob']))
                            {{ __('Today rain chance: :pct%', ['pct' => $forecast['days'][0]['precip_prob']]) }}
                        @else
                            {{ __('Current rainfall') }}
                        @endif
                    </span>
                </div>
            </div>

            <!-- Card 3: Marine Wave & Swell (Seaports only) -->
            @if($selectedPort['is_seaport'])
                <div class="p-5 rounded-xl theme-card border theme-border space-y-3 transition-colors duration-200">
                    <div class="flex items-center justify-between pb-2 border-b theme-border">
                        <span class="text-xs font-medium theme-heading">{{ __('Marine wave & swell') }}</span>
                        <span class="text-xs font-mono text-[#9A4E1C]">Open-Meteo Marine</span>
                    </div>

                    @if(!empty($marineWeather['has_marine_data']))
                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <div>
                                    <span class="font-display text-2xl font-normal theme-heading tabular-nums">
                                        {{ number_format($marineWeather['wave_height'], 2) }}
                                    </span>
                                    <span class="text-xs theme-text-secondary ml-1">{{ __('m wave height') }}</span>
                                </div>
                                @if($marineWeather['wave_direction'] !== null)
                                    <div class="text-right">
                                        <span class="text-xs font-mono font-medium theme-heading block">{{ $marineWeather['wave_direction'] }}°</span>
                                        <span class="text-[10px] theme-text-muted">{{ __('Wave direction') }}</span>
                                    </div>
                                @endif
                            </div>

                            <div class="grid grid-cols-2 gap-2 text-xs pt-1 border-t theme-border">
                                <div class="p-2 rounded-lg theme-card-elevated border theme-border">
                                    <span class="text-[10px] theme-text-muted block">{{ __('Wave period') }}</span>
                                    <span class="font-medium font-mono theme-heading">{{ $marineWeather['wave_period'] !== null ? $marineWeather['wave_period'] . ' s' : __('N/A') }}</span>
                                </div>
                                <div class="p-2 rounded-lg theme-card-elevated border theme-border">
                                    <span class="text-[10px] theme-text-muted block">{{ __('Swell height') }}</span>
                                    <span class="font-medium font-mono theme-heading">{{ $marineWeather['swell_wave_height'] !== null ? number_format($marineWeather['swell_wave_height'], 2) . ' m' : __('N/A') }}</span>
                                </div>
                            </div>

                            @if(!empty($marineWeather['ocean_current_velocity']))
                                <div class="text-[11px] theme-text-secondary flex justify-between pt-1">
                                    <span>{{ __('Ocean current:') }}</span>
                                    <span class="font-mono font-medium theme-heading">{{ $marineWeather['ocean_current_velocity'] }} km/h {{ $marineWeather['ocean_current_direction'] !== null ? '(' . $marineWeather['ocean_current_direction'] . '°)' : '' }}</span>
                                </div>
                            @endif
                        </div>
                    @else
                        <div class="py-4 text-center space-y-1">
                            <svg class="w-8 h-8 mx-auto theme-text-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <p class="text-xs font-medium theme-heading">{{ __('No marine data for this port') }}</p>
                            <p class="text-[11px] theme-text-secondary">{{ __('Open-Meteo Marine API reports null wave metrics for this coastal coordinate.') }}</p>
                        </div>
                    @endif
                </div>
            @endif

            <!-- Card 4: Visibility -->
            <div class="p-5 rounded-xl theme-card border theme-border space-y-3 transition-colors duration-200">
                <div class="flex items-center justify-between pb-2 border-b theme-border">
                    <span class="text-xs font-medium theme-heading">{{ __('Visibility') }}</span>
                    <span class="text-xs font-mono text-[#9A4E1C]">{{ __('Atmospheric') }}</span>
                </div>
                <div class="flex items-center justify-between">
                    @if(isset($currentWeather['visibility_km']) && $currentWeather['visibility_km'] !== null)
                        <div>
                            <span class="font-display text-2xl font-normal theme-heading tabular-nums">
                                {{ $currentWeather['visibility_km'] }}
                            </span>
                            <span class="text-xs theme-text-secondary ml-1">km</span>
                        </div>
                        <span class="text-xs font-medium theme-text-secondary">
                            {{ $currentWeather['visibility_km'] >= 10 ? __('Optimal Line-of-Sight') : __('Reduced Visibility') }}
                        </span>
                    @else
                        <span class="text-xs font-medium theme-text-secondary">{{ __('Not reported for this observation') }}</span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- 7-Day Location Forecast Strip -->
    <div class="space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h3 class="font-display text-lg font-normal theme-heading">
                    {{ __('7-Day :facility Forecast', ['facility' => __($selectedPort['facility_title'])]) }}
                </h3>
                <p class="text-xs theme-text-secondary">
                    {{ __('Derived from Open-Meteo global meteorological model (context only, not a delay prediction).') }}
                </p>
            </div>
            <div class="text-xs theme-text-muted font-mono">
                {{ __('Attribution:') }} <a href="https://open-meteo.com" target="_blank" rel="noopener noreferrer" class="underline hover:text-[#9A4E1C] transition-colors">Open-Meteo (CC BY 4.0)</a>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-3">
            @foreach(($forecast['days'] ?? []) as $day)
                <div class="p-4 rounded-xl theme-card border theme-border text-center space-y-2 hover:border-[#9A4E1C]/40 transition-colors">
                    <span class="text-xs font-medium theme-heading block truncate">
                        {{ $day['day_name'] }}
                    </span>
                    <span class="text-xs font-medium text-[#9A4E1C] block">
                        {{ $day['condition'] }}
                    </span>

                    <div class="py-2 border-y theme-border my-1">
                        <span class="font-display text-lg font-normal theme-heading tabular-nums">
                            {{ round($day['temp_max']) }}°
                        </span>
                        <span class="text-xs theme-text-muted font-mono ml-1 tabular-nums">
                            / {{ round($day['temp_min']) }}°
                        </span>
                    </div>

                    <div class="space-y-1 text-xs theme-text-secondary font-mono tabular-nums">
                        <div>{{ __('Wind:') }} <strong class="font-medium theme-heading">{{ round($day['wind_max']) }} km/h</strong></div>
                        <div>{{ __('Rain:') }} <strong class="font-medium theme-heading">{{ $day['precip_prob'] }}%</strong></div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Location Comparison Matrix -->
    <div class="p-6 rounded-xl theme-card border theme-border space-y-4 transition-colors duration-200">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b theme-border">
            <div>
                <h3 class="font-display text-lg font-normal theme-heading">
                    {{ __('Location Meteorological Comparison Matrix') }}
                </h3>
                <p class="text-xs theme-text-secondary">
                    {{ __('Side-by-side temperature, wind, rain, visibility, and seaport wave height across active ports, airports, and depots.') }}
                </p>
            </div>
            <span class="text-xs font-mono font-medium text-[#9A4E1C]">
                {{ __(':count locations compared', ['count' => count($compareData)]) }}
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b theme-border text-[10px] font-mono uppercase tracking-wider theme-text-secondary">
                        <th class="py-3 px-4">{{ __('Location') }}</th>
                        <th class="py-3 px-4">{{ __('Type') }}</th>
                        <th class="py-3 px-4">{{ __('Code') }}</th>
                        <th class="py-3 px-4">{{ __('Condition') }}</th>
                        <th class="py-3 px-4">{{ __('Temp') }}</th>
                        <th class="py-3 px-4">{{ __('Wind') }}</th>
                        <th class="py-3 px-4">{{ __('Rain') }}</th>
                        <th class="py-3 px-4">{{ __('Visibility') }}</th>
                        <th class="py-3 px-4">{{ __('Wave Height') }}</th>
                        <th class="py-3 px-4 text-right">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y theme-border font-sans">
                    @foreach($compareData as $row)
                        <tr class="hover:bg-[#FAF8F4] transition-colors">
                            <td class="py-3 px-4 font-medium theme-heading">
                                {{ $row['name'] }}
                                <div class="text-[11px] theme-text-secondary font-normal">{{ $row['city'] }}, {{ $row['country'] }}</div>
                            </td>
                            <td class="py-3 px-4 text-xs theme-text-secondary">
                                {{ __($row['facility_title']) }}
                            </td>
                            <td class="py-3 px-4 font-mono font-medium text-[#9A4E1C]">
                                {{ $row['code'] }}
                            </td>
                            <td class="py-3 px-4 theme-text-secondary">
                                {{ $row['condition'] }}
                            </td>
                            <td class="py-3 px-4 font-mono font-medium theme-heading tabular-nums">
                                {{ $row['temp_c'] !== null ? $row['temp_c'] . '°C' : __('N/A') }}
                            </td>
                            <td class="py-3 px-4 font-mono tabular-nums">
                                <span class="font-medium theme-heading">{{ $row['wind_kph'] !== null ? $row['wind_kph'] . ' km/h' : __('N/A') }}</span>
                                @if($row['is_seaport'] && $row['beaufort_force'])
                                    <span class="text-[10px] theme-text-muted ml-1">(F{{ $row['beaufort_force'] }})</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 font-mono theme-text-secondary tabular-nums">
                                {{ number_format((float) ($row['rain_mm'] ?? 0), 1) }} mm
                            </td>
                            <td class="py-3 px-4 font-mono theme-text-secondary tabular-nums">
                                {{ $row['visibility_km'] !== null ? $row['visibility_km'] . ' km' : __('N/A') }}
                            </td>
                            <td class="py-3 px-4 font-mono tabular-nums">
                                @if(!$row['is_seaport'])
                                    <span class="text-[11px] font-sans theme-text-muted">{{ __('Seaports only') }}</span>
                                @elseif($row['has_marine_data'] && $row['wave_height'] !== null)
                                    <span class="font-medium theme-heading">{{ number_format($row['wave_height'], 2) }} m</span>
                                @else
                                    <span class="text-[11px] font-sans theme-text-muted">{{ __('No marine data') }}</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-right">
                                <a href="?location={{ urlencode($row['id']) }}" class="px-2.5 py-1 rounded-lg theme-card-elevated border theme-border font-medium text-[11px] hover:bg-[#141413] hover:text-[#F3F1EC] theme-heading transition-colors">
                                    {{ __('Inspect') }}
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const filterInput = document.getElementById('location-filter-input');
    const select = document.getElementById('location-selector');
    if (!filterInput || !select) return;

    filterInput.addEventListener('input', (e) => {
        const val = e.target.value.toLowerCase().trim();
        const options = select.querySelectorAll('option');
        options.forEach(opt => {
            const text = opt.textContent.toLowerCase();
            if (!val || text.includes(val)) {
                opt.style.display = '';
            } else {
                opt.style.display = 'none';
            }
        });
    });
});
</script>
@endsection
