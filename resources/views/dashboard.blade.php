@extends('layouts.app')

@section('content')
@php
    // Customer isolation: ensure recent shipments are scoped to current user
    $recentShipments = (isset($recentShipments) && $recentShipments->isNotEmpty())
        ? $recentShipments
        : \App\Models\Shipment::query()
            ->when(auth()->user()->role === 'customer', fn($q) => $q->where('customer_id', auth()->id()))
            ->with(['carrier', 'originLocation', 'destinationLocation', 'currentLocation', 'items'])
            ->latest()
            ->take(8)
            ->get();
@endphp

<div class="px-4 sm:px-6 lg:px-8 py-6 space-y-6 max-w-[1720px] mx-auto">
    <!-- Top Row: Unified 3-Column Hairline Multimodal Corridor Strip -->
    <div class="bg-white border border-[#141413]/12 rounded-xl grid grid-cols-1 sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-[#141413]/10 overflow-hidden">
        <!-- Sea Mode -->
        <a href="{{ route('shipments.index', ['mode' => 'SEA']) }}" class="p-4 sm:p-5 hover:bg-[#FAF8F4] transition-colors flex items-center justify-between gap-3 group">
            <div class="space-y-1">
                <span class="text-xs font-medium text-[#4A4843] flex items-center gap-1.5">
                    <x-mode-icon mode="SEA" class="w-4 h-4 text-[#9A4E1C]" />
                    <span>{{ __('Ocean freight (Sea)') }}</span>
                </span>
                <div class="font-display text-2xl sm:text-3xl font-normal text-[#141413] tabular-nums">
                    {{ $activeModesCount['SEA'] ?? 0 }} <span class="font-sans text-xs font-normal text-[#6B6760]">{{ __('active') }}</span>
                </div>
                <span class="text-[11px] text-[#6B6760] block">{{ __('Solid bezier maritime arcs') }}</span>
            </div>
            <span class="text-xs font-mono text-[#6B6760] group-hover:text-[#9A4E1C] transition-colors whitespace-nowrap shrink-0">
                {{ __('Sea') }} &rarr;
            </span>
        </a>

        <!-- Air Mode -->
        <a href="{{ route('shipments.index', ['mode' => 'AIR']) }}" class="p-4 sm:p-5 hover:bg-[#FAF8F4] transition-colors flex items-center justify-between gap-3 group">
            <div class="space-y-1">
                <span class="text-xs font-medium text-[#4A4843] flex items-center gap-1.5">
                    <x-mode-icon mode="AIR" class="w-4 h-4 text-[#9A4E1C]" />
                    <span>{{ __('Air freight (Air)') }}</span>
                </span>
                <div class="font-display text-2xl sm:text-3xl font-normal text-[#141413] tabular-nums">
                    {{ $activeModesCount['AIR'] ?? 0 }} <span class="font-sans text-xs font-normal text-[#6B6760]">{{ __('active') }}</span>
                </div>
                <span class="text-[11px] text-[#6B6760] block">{{ __('Dashed high-altitude flight curves') }}</span>
            </div>
            <span class="text-xs font-mono text-[#6B6760] group-hover:text-[#9A4E1C] transition-colors whitespace-nowrap shrink-0">
                {{ __('Air') }} &rarr;
            </span>
        </a>

        <!-- Road Mode -->
        <a href="{{ route('shipments.index', ['mode' => 'ROAD']) }}" class="p-4 sm:p-5 hover:bg-[#FAF8F4] transition-colors flex items-center justify-between gap-3 group">
            <div class="space-y-1">
                <span class="text-xs font-medium text-[#4A4843] flex items-center gap-1.5">
                    <x-mode-icon mode="ROAD" class="w-4 h-4 text-[#9A4E1C]" />
                    <span>{{ __('Road freight (Road)') }}</span>
                </span>
                <div class="font-display text-2xl sm:text-3xl font-normal text-[#141413] tabular-nums">
                    {{ $activeModesCount['ROAD'] ?? 0 }} <span class="font-sans text-xs font-normal text-[#6B6760]">{{ __('active') }}</span>
                </div>
                <span class="text-[11px] text-[#6B6760] block">{{ __('Direct overland haul lines') }}</span>
            </div>
            <span class="text-xs font-mono text-[#6B6760] group-hover:text-[#9A4E1C] transition-colors whitespace-nowrap shrink-0">
                {{ __('Road') }} &rarr;
            </span>
        </a>
    </div>

    <!-- Row 2: Compact Role-Scoped KPI Row -->
    <section aria-label="{{ __('Key shipment metrics') }}">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <!-- KPI 1: Total Shipments -->
            <a href="{{ route('shipments.index') }}" data-kpi="total" class="p-4 sm:p-5 rounded-xl bg-white border border-[#141413]/12 hover:border-[#9A4E1C]/50 transition-colors flex flex-col justify-between gap-2 min-h-[44px] cursor-pointer">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-[#4A4843]">{{ __('Total shipments') }}</span>
                </div>
                <div class="font-display text-3xl font-normal text-[#141413] tabular-nums">
                    {{ number_format($totalShipments) }}
                </div>
                <p class="text-[11px] text-[#6B6760] leading-snug">
                    {{ $totalShipments > 0 ? __(':count active across all modes', ['count' => $activeShipmentsCount]) : __('No consignments recorded yet') }}
                </p>
            </a>

            <!-- KPI 2: In Transit -->
            <a href="{{ route('shipments.index', ['status' => 'IN_TRANSIT']) }}" data-kpi="in_transit" class="p-4 sm:p-5 rounded-xl bg-white border border-[#141413]/12 hover:border-[#9A4E1C]/50 transition-colors flex flex-col justify-between gap-2 min-h-[44px] cursor-pointer">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-[#4A4843]">{{ __('In transit') }}</span>
                </div>
                <div class="font-display text-3xl font-normal text-[#141413] tabular-nums">
                    {{ number_format($inTransit) }}
                </div>
                <p class="text-[11px] text-[#6B6760] leading-snug">
                    {{ __('Shipments currently moving on route') }}
                </p>
            </a>

            <!-- KPI 3: Delivered -->
            <a href="{{ route('shipments.index', ['status' => 'DELIVERED']) }}" data-kpi="delivered" class="p-4 sm:p-5 rounded-xl bg-white border border-[#141413]/12 hover:border-[#9A4E1C]/50 transition-colors flex flex-col justify-between gap-2 min-h-[44px] cursor-pointer">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-[#4A4843]">{{ __('Delivered') }}</span>
                </div>
                <div class="font-display text-3xl font-normal text-[#141413] tabular-nums">
                    {{ number_format($delivered) }}
                </div>
                <p class="text-[11px] text-[#6B6760] leading-snug">
                    {{ $delivered > 0 ? __(':rate% delivered on schedule', ['rate' => number_format($onTimeRate, 1)]) : __('Completed consignments') }}
                </p>
            </a>

            <!-- KPI 4: Delayed + Delay Rate -->
            <a href="{{ route('shipments.index', ['is_delayed' => '1']) }}" data-kpi="delayed" class="p-4 sm:p-5 rounded-xl bg-white border border-[#141413]/12 hover:border-[#B06A2B]/60 transition-colors flex flex-col justify-between gap-2 min-h-[44px] cursor-pointer">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-[#4A4843]">{{ __('Delayed') }}</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-medium font-mono tabular-nums {{ $delayRate > 0 ? 'bg-[#FBF4EC] text-[#9A4E1C] border border-[#B06A2B]/25' : 'bg-[#EEF4F0] text-[#3D6B52] border border-[#3D6B52]/20' }}">
                        {{ number_format($delayRate, 1) }}%
                    </span>
                </div>
                <div class="font-display text-3xl font-normal text-[#141413] tabular-nums">
                    {{ number_format($delayed) }}
                </div>
                <p class="text-[11px] text-[#6B6760] leading-snug">
                    {{ __('Delay rate: :rate% of :active active', ['rate' => number_format($delayRate, 1), 'active' => $activeShipmentsCount]) }}
                </p>
            </a>

            <!-- KPI 5: Open Exceptions + Exception Rate -->
            <a href="{{ route('shipments.index', ['has_open_exceptions' => '1']) }}" data-kpi="open_exceptions" class="p-4 sm:p-5 rounded-xl bg-white border border-[#141413]/12 hover:border-[#9E3B3B]/50 transition-colors flex flex-col justify-between gap-2 min-h-[44px] cursor-pointer">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-[#4A4843]">{{ __('Open exceptions') }}</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-medium font-mono tabular-nums {{ $exceptionRate > 0 ? 'bg-[#FAF0F0] text-[#9E3B3B] border border-[#9E3B3B]/25' : 'bg-[#EEF4F0] text-[#3D6B52] border border-[#3D6B52]/20' }}">
                        {{ number_format($exceptionRate, 1) }}%
                    </span>
                </div>
                <div class="font-display text-3xl font-normal text-[#141413] tabular-nums">
                    {{ number_format($openExceptions) }}
                </div>
                <p class="text-[11px] text-[#6B6760] leading-snug">
                    {{ __('Exception rate: :rate% of :active active', ['rate' => number_format($exceptionRate, 1), 'active' => $activeShipmentsCount]) }}
                </p>
            </a>
        </div>
    </section>

    <!-- TOP SECTION: Deep Obsidian Global View (3D Earth Globe / 2D Map) + Main Statistics -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <!-- LEFT 9 COLS: Maritime Night-Slate "Global View" Focal Stage -->
        <div id="dashboard-map-shell" data-map-data-url="{{ route('dashboard.map-data') }}" class="xl:col-span-9 relative rounded-2xl bg-[#131B26] text-[#F3F1EC] border border-[#141413]/15 overflow-hidden flex flex-col justify-between min-h-[540px]">
            <!-- Top Controls Overlay: Title, Status, Delay Popover, Coordinates + Filter Tabs & Legend -->
            <div class="relative z-20 p-3.5 sm:p-6 flex flex-col xl:flex-row xl:items-start justify-between gap-2.5 sm:gap-4 pointer-events-none">
                <!-- Left Title & Compact Delay Popover -->
                <div class="space-y-1.5 sm:space-y-2 max-w-sm shrink-0 pointer-events-auto font-sans bg-[#141413]/88 backdrop-blur-sm rounded-xl p-3 sm:p-3.5 border border-[#F3F1EC]/12">
                    <div>
                        <div class="flex items-center gap-2.5">
                            <h1 class="font-display text-2xl sm:text-3xl font-normal text-[#F3F1EC] tracking-[-0.02em]">
                                {{ __('Global view') }}
                            </h1>
                            <span class="text-[11px] px-2 py-0.5 rounded bg-[#F3F1EC]/10 text-[#D4914A] border border-[#F3F1EC]/12 font-sans">
                                {{ __('Overview') }}
                            </span>
                        </div>
                        <p class="text-xs text-[#B5B0A6] mt-1">{{ __('Global route map • Operator-recorded checkpoints') }}</p>
                        <div class="flex flex-wrap items-center gap-3 mt-2">
                            <div class="flex items-center gap-1.5">
                                <span class="inline-flex rounded-full h-2 w-2 bg-[#73A588]"></span>
                                <span class="text-xs font-medium text-[#73A588] font-sans">
                                    {{ __('Verified milestones') }}
                                </span>
                            </div>

                            <!-- "How delays are calculated" popover -->
                            <details class="relative inline-block text-xs">
                                <summary class="cursor-pointer text-[#D4914A] hover:underline font-medium inline-flex items-center gap-1 focus:outline-none">
                                    <span>{{ __('How delays are calculated') }}</span>
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                </summary>
                                <div class="absolute left-0 mt-2 w-72 p-4 rounded-xl bg-[#1C1B19] border border-[#F3F1EC]/14 shadow-xl space-y-2.5 z-30 font-sans text-[#F3F1EC]">
                                    <div class="flex items-center justify-between pb-1.5 border-b border-[#F3F1EC]/10">
                                        <span class="font-medium text-xs text-[#F3F1EC]">{{ __('Delay evaluation rules') }}</span>
                                        <span class="text-[10px] text-[#8E897F]">{{ __('Rule engine') }}</span>
                                    </div>
                                    <p class="text-[11px] text-[#B5B0A6] leading-relaxed">
                                        {{ __('Variance evaluation comparing ETA against expected arrival milestones using database thresholds.') }}
                                    </p>
                                    <div class="grid grid-cols-3 gap-1.5 text-center text-[10px] font-mono">
                                        <div class="p-1.5 rounded-lg bg-[#141413] border border-[#C89B5A]/30">
                                            <span class="block font-medium text-[#C89B5A]">{{ __('Low') }}</span>
                                            <span class="text-[#B5B0A6]">&le; {{ (int) $delayLowHours }}h</span>
                                        </div>
                                        <div class="p-1.5 rounded-lg bg-[#141413] border border-[#D4914A]/30">
                                            <span class="block font-medium text-[#D4914A]">{{ __('Medium') }}</span>
                                            <span class="text-[#B5B0A6]">&le; {{ (int) $delayMediumHours }}h</span>
                                        </div>
                                        <div class="p-1.5 rounded-lg bg-[#141413] border border-[#C96565]/30">
                                            <span class="block font-medium text-[#C96565]">{{ __('High') }}</span>
                                            <span class="text-[#B5B0A6]">&gt; {{ (int) $delayMediumHours }}h</span>
                                        </div>
                                    </div>
                                    <div class="pt-1">
                                        <a href="{{ route('shipments.index', ['is_delayed' => 1]) }}" class="w-full inline-flex items-center justify-center gap-1 px-3 py-1.5 rounded-lg bg-[#F3F1EC] hover:bg-[#D4914A] text-[#141413] font-medium text-[11px] transition-colors">
                                            {{ __('Filter delayed shipments (:count)', ['count' => $delayed ?? 0]) }} &rarr;
                                        </a>
                                    </div>
                                </div>
                            </details>
                        </div>

                        <!-- Camera Center Coordinates Display (Desktop/Tablet) -->
                        <div class="hidden sm:block text-[11px] text-[#8E897F] pt-2 font-sans">
                            {{ __('Map center (lat, lng):') }} <span id="map-coord-lat" class="font-mono text-[#D4914A] font-medium">18.000000</span>, <span id="map-coord-lng" class="font-mono text-[#D4914A] font-medium">110.000000</span>
                        </div>
                    </div>
                </div>

                <!-- Map Mode & Filter Tabs + Legend -->
                <div class="pointer-events-auto flex flex-col items-start xl:items-end gap-2 max-w-full xl:max-w-[58%]">
                    <!-- Mode & Filter Tabs -->
                    <div class="flex items-center p-1 rounded-lg bg-[#1C1B19]/90 border border-[#F3F1EC]/12 overflow-x-auto max-w-full text-xs">
                        <button
                            type="button"
                            onclick="setMapFilter('ALL')"
                            id="tab-filter-all"
                            aria-pressed="true"
                            class="px-2.5 py-1 rounded-md font-medium transition map-filter-tab bg-[#F3F1EC] text-[#141413] cursor-pointer inline-flex items-center gap-1 whitespace-nowrap"
                        >
                            <span>{{ __('All') }}</span>
                        </button>
                        <button
                            type="button"
                            onclick="setMapFilter('SEA')"
                            id="tab-filter-sea"
                            aria-pressed="false"
                            class="px-2.5 py-1 rounded-md font-normal transition map-filter-tab text-[#B5B0A6] hover:text-[#F3F1EC] cursor-pointer inline-flex items-center gap-1 whitespace-nowrap"
                        >
                            <x-mode-icon mode="SEA" class="w-3.5 h-3.5" />
                            <span>{{ __('Sea') }}</span>
                        </button>
                        <button
                            type="button"
                            onclick="setMapFilter('AIR')"
                            id="tab-filter-air"
                            aria-pressed="false"
                            class="px-2.5 py-1 rounded-md font-normal transition map-filter-tab text-[#B5B0A6] hover:text-[#F3F1EC] cursor-pointer inline-flex items-center gap-1 whitespace-nowrap"
                        >
                            <x-mode-icon mode="AIR" class="w-3.5 h-3.5" />
                            <span>{{ __('Air') }}</span>
                        </button>
                        <button
                            type="button"
                            onclick="setMapFilter('ROAD')"
                            id="tab-filter-road"
                            aria-pressed="false"
                            class="px-2.5 py-1 rounded-md font-normal transition map-filter-tab text-[#B5B0A6] hover:text-[#F3F1EC] cursor-pointer inline-flex items-center gap-1 whitespace-nowrap"
                        >
                            <x-mode-icon mode="ROAD" class="w-3.5 h-3.5" />
                            <span>{{ __('Road') }}</span>
                        </button>
                        <span class="w-px h-3.5 bg-[#F3F1EC]/15 mx-1 shrink-0"></span>
                        <button
                            type="button"
                            onclick="setMapFilter('DELAYED')"
                            id="tab-filter-delayed"
                            aria-pressed="false"
                            class="px-2.5 py-1 rounded-md font-normal transition map-filter-tab text-[#B5B0A6] hover:text-[#D4914A] cursor-pointer inline-flex items-center gap-1 whitespace-nowrap"
                        >
                            <span>{{ __('Delayed') }}</span>
                        </button>
                        <button
                            type="button"
                            onclick="setMapFilter('EXCEPTIONS')"
                            id="tab-filter-exceptions"
                            aria-pressed="false"
                            class="px-2.5 py-1 rounded-md font-normal transition map-filter-tab text-[#B5B0A6] hover:text-[#C96565] cursor-pointer inline-flex items-center gap-1 whitespace-nowrap"
                        >
                            <span>{{ __('Exceptions') }}</span>
                        </button>
                    </div>

                    <!-- Compact Mobile Legend Toggle -->
                    <details class="sm:hidden relative">
                        <summary class="px-2.5 py-1 rounded-lg bg-[#1C1B19]/90 border border-[#F3F1EC]/12 text-[11px] font-medium text-[#B5B0A6] hover:text-[#F3F1EC] cursor-pointer inline-flex items-center gap-1.5 list-none">
                            <span class="w-2 h-2 rounded-full bg-[#52A87E] inline-block"></span>
                            <span>{{ __('Map legend') }}</span>
                        </summary>
                        <div class="mt-1.5 p-2.5 rounded-lg bg-[#1C1B19]/95 border border-[#F3F1EC]/14 text-[10px] text-[#B5B0A6] flex flex-wrap items-center gap-x-3 gap-y-1.5 shadow-xl">
                            <span class="flex items-center gap-1"><span class="w-3 h-0.5 bg-[#52A87E] rounded inline-block"></span> {{ __('Sea') }}</span>
                            <span class="flex items-center gap-1"><span class="w-3 h-0.5 border-b-2 border-dashed border-[#52A87E] inline-block"></span> {{ __('Air') }}</span>
                            <span class="flex items-center gap-1"><span class="w-3 h-0.5 bg-[#52A87E] rounded inline-block"></span> {{ __('Road') }}</span>
                            <span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-[#52A87E] inline-block"></span> {{ __('On time') }}</span>
                            <span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-[#D4914A] inline-block"></span> {{ __('Delayed') }}</span>
                            <span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-[#C96565] inline-block"></span> {{ __('Exception') }}</span>
                        </div>
                    </details>

                    <!-- Legend Pill (Desktop/Tablet) -->
                    <div class="hidden sm:flex px-3 py-1.5 rounded-lg bg-[#1C1B19]/85 border border-[#F3F1EC]/10 text-[10px] text-[#B5B0A6] flex-wrap items-center justify-start xl:justify-end gap-x-3 gap-y-1 max-w-full">
                        <span class="flex items-center gap-1">
                            <span class="w-3 h-0.5 bg-[#52A87E] rounded inline-block"></span>
                            <x-mode-icon mode="SEA" class="w-3 h-3 text-[#B5B0A6]" />
                            <span>{{ __('Sea (Solid arc)') }}</span>
                        </span>
                        <span class="flex items-center gap-1">
                            <span class="w-3 h-0.5 border-b-2 border-dashed border-[#52A87E] inline-block"></span>
                            <x-mode-icon mode="AIR" class="w-3 h-3 text-[#B5B0A6]" />
                            <span>{{ __('Air (Dashed high arc)') }}</span>
                        </span>
                        <span class="flex items-center gap-1">
                            <span class="w-3 h-0.5 bg-[#52A87E] rounded inline-block"></span>
                            <x-mode-icon mode="ROAD" class="w-3 h-3 text-[#B5B0A6]" />
                            <span>{{ __('Road (Straight line)') }}</span>
                        </span>
                        <span class="w-px h-3 bg-[#F3F1EC]/15 hidden sm:inline-block"></span>
                        <span class="flex items-center gap-1">
                            <span class="w-2 h-2 rounded-full bg-[#52A87E] inline-block"></span> {{ __('On time') }}
                        </span>
                        <span class="flex items-center gap-1">
                            <span class="w-2 h-2 rounded-full bg-[#C89B5A] inline-block"></span> {{ __('Low') }}
                        </span>
                        <span class="flex items-center gap-1">
                            <span class="w-2 h-2 rounded-full bg-[#D4914A] inline-block"></span> {{ __('Medium') }}
                        </span>
                        <span class="flex items-center gap-1">
                            <span class="w-2 h-2 rounded-full bg-[#C96565] inline-block"></span> {{ __('High / Exception') }}
                        </span>
                        <span class="w-px h-3 bg-[#F3F1EC]/15 hidden sm:inline-block"></span>
                        <span class="flex items-center gap-1">
                            <span class="w-2 h-2 rounded-full bg-[#F3F1EC] inline-block"></span> {{ __('Origin') }}
                        </span>
                        <span class="flex items-center gap-1">
                            <span class="w-2 h-2 rounded-full bg-[#D4914A] inline-block"></span> {{ __('Destination') }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- 3D Earth Globe Canvas (Default) -->
            <div id="globe-3d-canvas" class="absolute inset-0 w-full h-full z-10 cursor-grab active:cursor-grabbing transition-opacity duration-200"></div>

            <!-- 2D Leaflet Map Canvas (Alternative) -->
            <div id="globe-2d-canvas" data-map-data-url="{{ route('dashboard.map-data') }}" role="region" aria-label="{{ __('2D Leaflet shipment route map') }}" class="absolute inset-0 w-full h-full z-10 hidden bg-[#141413] transition-opacity duration-200"></div>

            <!-- Empty / Loading / Error States Inside Map -->
            <div id="map-empty-state" role="status" aria-live="polite" class="{{ count($mapData['shipments'] ?? []) === 0 ? '' : 'hidden ' }}absolute inset-0 z-20 flex items-center justify-center p-6 pointer-events-none">
                <div class="px-5 py-4 rounded-xl bg-[#1C1B19] border border-[#F3F1EC]/14 text-center max-w-xs space-y-1 pointer-events-auto">
                    <p class="text-sm font-medium text-[#F3F1EC]">{{ __('No routes match this filter') }}</p>
                    <p class="text-xs text-[#B5B0A6]">{{ __('Select another mode or clear the active filter.') }}</p>
                </div>
            </div>

            <div id="map-loading-state" aria-live="polite" class="hidden absolute bottom-20 left-6 z-20 pointer-events-none">
                <div class="px-3 py-1.5 rounded-lg bg-[#1C1B19] border border-[#F3F1EC]/14 text-[11px] font-medium text-[#B5B0A6]">
                    {{ __('Updating routes...') }}
                </div>
            </div>

            <div id="map-error-state" role="alert" class="hidden absolute bottom-20 right-6 z-20 pointer-events-none">
                <div class="px-3 py-1.5 rounded-lg bg-[#1C1B19] border border-[#F43F5E]/40 text-[11px] font-medium text-[#FCA5A5]">
                    {{ __('Could not refresh live map routes. Showing cached routes.') }}
                </div>
            </div>

            <!-- Bottom Mode Switcher Pill [ 3D ] | [ 2D ] & Zoom Buttons -->
            <div class="relative z-20 p-5 sm:p-6 flex items-center justify-between pointer-events-none mt-auto">
                <div class="flex items-center gap-2 pointer-events-auto">
                    <!-- 3D / 2D Switcher Pill -->
                    <div class="flex items-center p-1 rounded-full bg-[#1C1B19]/90 border border-[#F3F1EC]/12">
                        <button
                            id="btn-mode-3d"
                            type="button"
                            aria-pressed="true"
                            onclick="window.CargoTrace && window.CargoTrace.setMapMode ? window.CargoTrace.setMapMode('3D') : null"
                            class="px-3.5 py-1 rounded-full text-xs font-medium bg-[#F3F1EC] text-[#141413] transition-colors flex items-center gap-1.5 cursor-pointer"
                        >
                            <x-mode-icon mode="GLOBE" class="w-3.5 h-3.5" />
                            <span>3D</span>
                        </button>
                        <button
                            id="btn-mode-2d"
                            type="button"
                            aria-pressed="false"
                            onclick="window.CargoTrace && window.CargoTrace.setMapMode ? window.CargoTrace.setMapMode('2D') : null"
                            class="px-3.5 py-1 rounded-full text-xs font-normal text-[#B5B0A6] hover:text-[#F3F1EC] transition-colors flex items-center gap-1.5 cursor-pointer"
                        >
                            <x-mode-icon mode="MAP" class="w-3.5 h-3.5" />
                            <span>2D</span>
                        </button>
                    </div>
                </div>

                <!-- Zoom Controls - / + -->
                <div class="flex items-center gap-1.5 pointer-events-auto bg-[#1C1B19]/90 border border-[#F3F1EC]/12 p-1 rounded-full">
                    <span class="text-[11px] font-medium text-[#8E897F] pl-2.5">{{ __('Zoom') }}</span>
                    <button
                        type="button"
                        aria-label="{{ __('Zoom out') }}"
                        onclick="window.CargoTrace && window.CargoTrace.zoomMap ? window.CargoTrace.zoomMap('out') : null"
                        class="w-7 h-7 rounded-full bg-[#2A2825] text-[#F3F1EC] flex items-center justify-center font-medium text-xs hover:bg-[#3A3733] transition cursor-pointer"
                        title="{{ __('Zoom out') }}"
                    >
                        &minus;
                    </button>
                    <button
                        type="button"
                        aria-label="{{ __('Zoom in') }}"
                        onclick="window.CargoTrace && window.CargoTrace.zoomMap ? window.CargoTrace.zoomMap('in') : null"
                        class="w-7 h-7 rounded-full bg-[#F3F1EC] text-[#141413] flex items-center justify-center font-medium text-xs hover:bg-[#D4914A] transition cursor-pointer"
                        title="{{ __('Zoom in') }}"
                    >
                        &#43;
                    </button>
                </div>
            </div>
        </div>

        <!-- RIGHT 3 COLS: "Main Statistics" Stack -->
        <div class="xl:col-span-3 flex flex-col justify-between gap-4 font-sans">
            <h2 class="text-sm font-medium text-[#141413] tracking-tight flex items-center justify-between font-sans">
                <span>{{ __('Main statistics') }}</span>
                <span class="text-xs text-[#6B6760] font-normal">{{ __('Portfolio & mode mix') }}</span>
            </h2>

            <!-- Card 1: Total Cargo Valuation & Volume -->
            <div class="p-5 rounded-xl bg-white border border-[#141413]/12 flex flex-col justify-between flex-1">
                <div class="flex items-center justify-between gap-2 text-xs text-[#4A4843] font-medium">
                    <span title="{{ __('Declared value converted to USD at the latest cached rate') }}" class="cursor-help border-b border-dotted border-[#141413]/25">
                        {{ __('Total cargo valuation') }}
                    </span>
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-medium bg-[#FAF8F4] text-[#9A4E1C] border border-[#141413]/12 font-mono tabular-nums whitespace-nowrap">
                        {{ number_format($totalVolumeCbm, 0) }} CBM
                    </span>
                </div>
                <div class="font-display text-3xl font-normal text-[#141413] tracking-tight my-2 tabular-nums">
                    @if($totalValueUsd >= 1000)
                        ${{ number_format($totalValueUsd / 1000, 0) }}k
                    @else
                        ${{ number_format($totalValueUsd, 0) }}
                    @endif
                    <span class="text-xs font-sans font-normal text-[#6B6760]">USD</span>
                </div>
                <!-- Mini Sparkline SVG: 14-Day Shipment Volume Created -->
                <div class="h-10 w-full mt-2" title="{{ __('Shipments created per day (last 14 days)') }}">
                    @if($spark1Flat)
                        <div class="h-full w-full flex items-center justify-center text-[11px] text-[#6B6760] border border-dashed border-[#141413]/15 rounded-lg">
                            {{ __('Not enough data yet') }}
                        </div>
                    @else
                        <svg class="w-full h-full overflow-visible" viewBox="0 0 200 40">
                            <defs>
                                <linearGradient id="spark1" x1="0" y1="0" x2="0" y2="1">
                                    <stop offset="0%" stop-color="#9A4E1C" stop-opacity="0.24"/>
                                    <stop offset="100%" stop-color="#9A4E1C" stop-opacity="0"/>
                                </linearGradient>
                            </defs>
                            <path d="{{ $sparkline1Area }}" fill="url(#spark1)"/>
                            <path d="{{ $sparkline1Path }}" fill="none" stroke="#9A4E1C" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    @endif
                </div>
            </div>

            <!-- Card 2: On-Time Delivery Rate -->
            <div class="p-5 rounded-xl bg-white border border-[#141413]/12 flex flex-col justify-between flex-1">
                <div class="flex items-center justify-between gap-2 text-xs text-[#4A4843] font-medium">
                    <span>{{ __('On-time delivery rate') }}</span>
                    @if($onTimeComparison)
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-medium bg-[#EEF4F0] text-[#3D6B52] border border-[#3D6B52]/20 font-mono tabular-nums whitespace-nowrap">
                            {{ $onTimeComparison }}
                        </span>
                    @else
                        <span class="text-[11px] font-mono text-[#6B6760] tabular-nums whitespace-nowrap">
                            {{ __(':count delivered', ['count' => number_format($delivered)]) }}
                        </span>
                    @endif
                </div>
                <div class="font-display text-3xl font-normal text-[#141413] tracking-tight my-2 tabular-nums">
                    {{ number_format($onTimeRate, 1) }}%
                    <span class="text-xs font-sans font-normal text-[#6B6760]">{{ __('on schedule') }}</span>
                </div>
                <!-- Mini Sparkline SVG: 8-Week On-Time Rate -->
                <div class="h-10 w-full mt-2" title="{{ __('Weekly on-time performance (last 8 weeks)') }}">
                    @if($spark2Flat)
                        <div class="h-full w-full flex items-center justify-center text-[11px] text-[#6B6760] border border-dashed border-[#141413]/15 rounded-lg">
                            {{ __('Not enough data yet') }}
                        </div>
                    @else
                        <svg class="w-full h-full overflow-visible" viewBox="0 0 200 40">
                            <defs>
                                <linearGradient id="spark2" x1="0" y1="0" x2="0" y2="1">
                                    <stop offset="0%" stop-color="#3D6B52" stop-opacity="0.20"/>
                                    <stop offset="100%" stop-color="#3D6B52" stop-opacity="0"/>
                                </linearGradient>
                            </defs>
                            <path d="{{ $sparkline2Area }}" fill="url(#spark2)"/>
                            <path d="{{ $sparkline2Path }}" fill="none" stroke="#3D6B52" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    @endif
                </div>
            </div>

            <!-- Card 3: Mode Mix Breakdown (Sea vs Air vs Road) -->
            <div class="p-5 rounded-xl bg-white border border-[#141413]/12 flex flex-col justify-between flex-1 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs text-[#4A4843] font-medium">{{ __('Mode mix') }}</span>
                    <span class="text-[11px] text-[#6B6760] font-sans">{{ __('Active shipments by mode') }}</span>
                </div>

                @php
                    $seaShare = $modeMix['SEA']['share'] ?? 0;
                    $airShare = $modeMix['AIR']['share'] ?? 0;
                    $roadShare = $modeMix['ROAD']['share'] ?? 0;
                @endphp

                <!-- Segmented Multimodal Share Bar -->
                <div class="w-full h-2 rounded-full bg-[#EAE6DD] overflow-hidden flex" aria-label="{{ __('Transport mode distribution bar') }}">
                    @if($totalShipments > 0)
                        <div class="h-full bg-[#141413] transition-all" style="width: {{ $seaShare }}%" title="{{ __('Sea') }}: {{ number_format($seaShare, 1) }}%"></div>
                        <div class="h-full bg-[#9A4E1C] transition-all" style="width: {{ $airShare }}%" title="{{ __('Air') }}: {{ number_format($airShare, 1) }}%"></div>
                        <div class="h-full bg-[#8E897F] transition-all" style="width: {{ $roadShare }}%" title="{{ __('Road') }}: {{ number_format($roadShare, 1) }}%"></div>
                    @endif
                </div>

                <!-- Per-Mode Breakdown Rows -->
                <div class="space-y-1 text-xs">
                    @foreach(['SEA' => 'text-[#141413]', 'AIR' => 'text-[#9A4E1C]', 'ROAD' => 'text-[#6B6760]'] as $mixKey => $mixColor)
                        @php $mixItem = $modeMix[$mixKey] ?? ['label' => __(ucfirst(strtolower($mixKey))), 'count' => 0, 'active' => 0, 'share' => 0]; @endphp
                        <a href="{{ route('shipments.index', ['mode' => $mixKey]) }}" class="flex items-center justify-between py-1.5 px-2 -mx-2 rounded-lg hover:bg-[#FAF8F4] transition-colors">
                            <span class="inline-flex items-center gap-2 font-medium text-[#141413]">
                                <x-mode-icon :mode="$mixKey" class="w-3.5 h-3.5 {{ $mixColor }}" />
                                <span>{{ $mixItem['label'] }}</span>
                            </span>
                            <span class="font-mono tabular-nums text-[11px]">
                                <strong class="text-[#141413] font-medium">{{ number_format($mixItem['count']) }}</strong>
                                <span class="text-[#6B6760] ml-1">({{ number_format($mixItem['share'], 1) }}%)</span>
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <!-- Row 4: Shipments by Status & Shipments by Carrier -->
    <section aria-labelledby="dashboard-charts-heading" class="p-6 rounded-xl bg-white border border-[#141413]/12 space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-4 border-b border-[#141413]/10">
            <div>
                <h2 id="dashboard-charts-heading" class="font-display text-xl font-normal text-[#141413] tracking-[-0.01em]">
                    {{ __('Shipment distribution') }}
                </h2>
                <p class="text-xs text-[#6B6760] mt-0.5">
                    {{ $user->role === 'customer' ? __('Your shipments grouped by lifecycle status and carrier') : __('All shipments grouped by lifecycle status and carrier') }}
                </p>
            </div>
            <a href="{{ route('analytics.index') }}" class="text-xs font-medium text-[#9A4E1C] hover:underline inline-flex items-center gap-1 min-h-[44px] self-start sm:self-auto">
                <span>{{ __('Full analytics') }}</span>
                <span>&rarr;</span>
            </a>
        </div>

        @if($totalShipments === 0)
            <div id="dashboard-charts-empty-state" class="py-10 px-4 rounded-xl bg-[#FAF8F4] border border-dashed border-[#141413]/15 text-center space-y-2">
                <p class="text-sm font-medium text-[#141413]">{{ __('No shipments recorded yet') }}</p>
                <p class="text-xs text-[#6B6760] max-w-md mx-auto">
                    {{ __('Status and carrier breakdowns appear automatically once consignments are added to the database.') }}
                </p>
                @if(in_array($user->role, ['admin', 'operator'], true))
                    <div class="pt-2">
                        <a href="{{ route('shipments.create') }}" class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full bg-[#141413] hover:bg-[#9A4E1C] text-[#F3F1EC] font-medium text-xs transition min-h-[44px]">
                            <span>{{ __('New shipment') }}</span>
                        </a>
                    </div>
                @endif
            </div>
        @else
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <!-- Chart 1: Shipments by Status (Doughnut + Accessible Table Legend) -->
                <div class="lg:col-span-5 space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-medium text-[#141413]">{{ __('Shipments by status') }}</h3>
                        <span class="text-xs font-mono text-[#6B6760] tabular-nums">{{ __(':count total', ['count' => number_format($totalShipments)]) }}</span>
                    </div>

                    <div class="h-52 w-full max-w-[240px] mx-auto">
                        <canvas id="shipmentsStatusChart" role="img" aria-label="{{ __('Doughnut chart of shipments by lifecycle status') }}"></canvas>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-xs border-collapse" aria-label="{{ __('Shipments by status legend') }}">
                            <caption class="sr-only">{{ __('Shipments by status breakdown') }}</caption>
                            <thead>
                                <tr class="border-b border-[#141413]/12 text-[#6B6760] uppercase text-[10px] tracking-wider">
                                    <th scope="col" class="py-2 pr-2 text-left font-medium">{{ __('Status') }}</th>
                                    <th scope="col" class="py-2 px-2 text-right font-medium">{{ __('Count') }}</th>
                                    <th scope="col" class="py-2 pl-2 text-right font-medium">{{ __('Share') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#141413]/8">
                                @foreach($statusBreakdown as $row)
                                    @php
                                        $dotClass = match($row['status']) {
                                            'CREATED' => 'bg-[#B5B0A6]',
                                            'BOOKED' => 'bg-[#8E897F]',
                                            'PICKED_UP' => 'bg-[#B06A2B]',
                                            'IN_TRANSIT' => 'bg-[#141413]',
                                            'DELIVERED' => 'bg-[#3D6B52]',
                                            default => 'bg-[#B5B0A6]',
                                        };
                                    @endphp
                                    <tr>
                                        <th scope="row" class="py-2 pr-2 font-normal text-left">
                                            <a href="{{ route('shipments.index', ['status' => $row['status']]) }}" class="inline-flex items-center gap-2 text-[#141413] hover:text-[#9A4E1C] transition-colors">
                                                <span class="w-2.5 h-2.5 rounded-full shrink-0 {{ $dotClass }}" aria-hidden="true"></span>
                                                <span>{{ $row['label'] }}</span>
                                            </a>
                                        </th>
                                        <td class="py-2 px-2 text-right font-mono font-medium text-[#141413] tabular-nums">{{ number_format($row['count']) }}</td>
                                        <td class="py-2 pl-2 text-right font-mono text-[#6B6760] tabular-nums">{{ number_format($row['share'], 1) }}%</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Chart 2: Shipments by Carrier (Horizontal Bar Top 6 + Others + Accessible Table Legend) -->
                <div class="lg:col-span-7 lg:border-l border-[#141413]/10 lg:pl-6 space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-medium text-[#141413]">{{ __('Shipments by carrier') }}</h3>
                        <span class="text-xs text-[#6B6760]">{{ __('Top 6 carriers plus others') }}</span>
                    </div>

                    <div class="h-52 w-full">
                        <canvas id="carrierBarChart" role="img" aria-label="{{ __('Horizontal bar chart of shipments by carrier') }}"></canvas>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-xs border-collapse" aria-label="{{ __('Shipments by carrier legend') }}">
                            <caption class="sr-only">{{ __('Shipments by carrier breakdown') }}</caption>
                            <thead>
                                <tr class="border-b border-[#141413]/12 text-[#6B6760] uppercase text-[10px] tracking-wider">
                                    <th scope="col" class="py-2 pr-2 text-left font-medium">{{ __('Carrier') }}</th>
                                    <th scope="col" class="py-2 px-2 text-right font-medium">{{ __('Count') }}</th>
                                    <th scope="col" class="py-2 pl-2 text-right font-medium">{{ __('Share') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#141413]/8">
                                @foreach($carrierStats as $c)
                                    <tr>
                                        <th scope="row" class="py-2 pr-2 font-normal text-left">
                                            @if(empty($c['is_others']) && !empty($c['id']))
                                                <a href="{{ route('shipments.index', ['carrier_id' => $c['id']]) }}" class="inline-flex items-center gap-2 text-[#141413] hover:text-[#9A4E1C] transition-colors">
                                                    <span class="w-2.5 h-2.5 rounded-sm shrink-0 bg-[#141413]" aria-hidden="true"></span>
                                                    <span>{{ $c['name'] }}</span>
                                                    <span class="text-[10px] font-mono text-[#6B6760]">({{ $c['code'] }})</span>
                                                </a>
                                            @else
                                                <span class="inline-flex items-center gap-2 text-[#4A4843]">
                                                    <span class="w-2.5 h-2.5 rounded-sm shrink-0 bg-[#B5B0A6]" aria-hidden="true"></span>
                                                    <span>{{ __('Others (:count carriers)', ['count' => $c['carrier_count'] ?? 0]) }}</span>
                                                </span>
                                            @endif
                                        </th>
                                        <td class="py-2 px-2 text-right font-mono font-medium text-[#141413] tabular-nums">{{ number_format($c['count']) }}</td>
                                        <td class="py-2 pl-2 text-right font-mono text-[#6B6760] tabular-nums">{{ number_format($c['share'], 1) }}%</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
    </section>

    <!-- Row 5: Freight Activities Table (Full Width) -->
    <div class="p-6 rounded-xl bg-white border border-[#141413]/12 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-[#141413]/10">
            <div>
                <h2 class="font-display text-xl font-normal text-[#141413] tracking-[-0.01em]">
                    {{ __('Freight activities') }}
                </h2>
                <p class="text-xs text-[#6B6760] mt-0.5">{{ __('Click any consignment row to focus camera on the 3D globe or 2D map') }}</p>
            </div>

            <!-- Search Input in Header -->
            <div class="relative w-full sm:w-64">
                <input
                    type="text"
                    id="activities-search-input"
                    aria-label="{{ __('Search freight activities') }}"
                    placeholder="{{ __('Search tracking no., reference, hub...') }}"
                    onkeyup="filterActivitiesTable()"
                    class="w-full min-h-[38px] pl-9 pr-3 py-2 rounded-lg bg-[#FAF8F4] border border-[#141413]/15 text-[#141413] placeholder-[#6B6760] text-xs focus:outline-none focus:border-[#9A4E1C]"
                >
                <svg class="w-4 h-4 text-[#6B6760] absolute left-3 top-2.5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
            </div>
        </div>

        <!-- Table Rows with Visual Route and FlyTo Click -->
        <div class="overflow-x-auto">
            <table class="w-full min-w-[700px] text-left text-xs border-collapse" id="activities-table">
                <thead>
                    <tr class="text-[#6B6760] uppercase text-[10px] font-medium tracking-wider border-b border-[#141413]/12">
                        <th class="py-3 px-3">{{ __('Cargo ID & Mode') }}</th>
                        <th class="py-3 px-4">{{ __('Freight Route & Corridor') }}</th>
                        <th class="py-3 px-3">{{ __('ETA Date') }}</th>
                        <th class="py-3 px-3">{{ __('Status') }}</th>
                        <th class="py-3 px-2 text-right">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#141413]/8">
                    @forelse($recentShipments as $s)
                        @php
                            $orig = $s->originLocation;
                            $dest = $s->destinationLocation;
                            $curr = $s->currentLocation;
                            $hasExceptions = $s->exceptions->isNotEmpty();
                            $sMode = strtoupper($s->transport_mode ?? 'SEA');
                            $focusLat = $curr?->latitude !== null ? (float) $curr->latitude : ($orig?->latitude !== null ? (float) $orig->latitude : null);
                            $focusLng = $curr?->longitude !== null ? (float) $curr->longitude : ($orig?->longitude !== null ? (float) $orig->longitude : null);
                        @endphp
                        <tr
                            class="activity-row cursor-pointer hover:bg-[#FAF8F4] transition-colors duration-150 border-l-2 border-transparent"
                            tabindex="0"
                            data-tracking="{{ $s->tracking_number }}"
                            onclick="if (event.target.closest('a, button')) return; window.CargoTrace && window.CargoTrace.focusMaritimeEntity ? window.CargoTrace.focusMaritimeEntity(@json($focusLat), @json($focusLng), '{{ $s->tracking_number }}') : null"
                            onkeydown="if ((event.key === 'Enter' || event.key === ' ') && !event.target.closest('a, button')) { event.preventDefault(); window.CargoTrace && window.CargoTrace.focusMaritimeEntity ? window.CargoTrace.focusMaritimeEntity(@json($focusLat), @json($focusLng), '{{ $s->tracking_number }}') : null; }"
                        >
                            <!-- Cargo ID & Carrier Icon -->
                            <td class="py-3.5 px-3">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-lg bg-[#FAF8F4] border border-[#141413]/10 text-[#141413] flex items-center justify-center shrink-0" title="{{ __('Mode: :mode', ['mode' => $sMode]) }}">
                                        <x-mode-icon :mode="$sMode" class="w-4 h-4 {{ $s->is_delayed ? 'text-[#B06A2B]' : 'text-[#9A4E1C]' }}" />
                                    </div>
                                    <div>
                                        <div class="flex items-center gap-1.5">
                                            <a href="{{ route('shipments.show', $s) }}" class="font-mono font-medium text-[#141413] hover:text-[#9A4E1C] block">
                                                {{ $s->tracking_number }}
                                            </a>
                                            <x-mode-badge :mode="$sMode" size="xs" />
                                        </div>
                                        <span class="text-[11px] text-[#6B6760] block font-sans mt-0.5">
                                            {{ $s->carrier->name ?? __('Freight Carrier') }}
                                            &bull; <span class="font-mono text-[#4A4843]">{{ $s->labeled_primary_reference }}</span>
                                        </span>
                                    </div>
                                </div>
                            </td>

                            <!-- Visual Route: ORIGIN ───> DESTINATION -->
                            <td class="py-3.5 px-4">
                                <div class="space-y-1 max-w-xs">
                                    <div class="flex items-center justify-between text-[11px] font-mono">
                                        <span class="font-medium text-[#141413]">{{ $orig->display_code ?? 'ORI' }}</span>
                                        <span class="text-[10px] text-[#6B6760] font-mono" title="{{ __('Great-circle distance between locations') }}">
                                            {{ $s->status === 'DELIVERED' ? __('Arrived') : ($s->great_circle_distance_nm ? number_format($s->great_circle_distance_nm) . ' nm' : ($sMode === 'ROAD' ? __('Road Leg') : __('Direct Corridor'))) }}
                                        </span>
                                        <span class="font-medium text-[#141413]">{{ $dest->display_code ?? 'DST' }}</span>
                                    </div>
                                    <!-- Visual Progress Line -->
                                    <div class="w-full h-1.5 rounded-full bg-[#EAE6DD] overflow-hidden">
                                        <div
                                            class="h-full rounded-full transition-all duration-500 {{ $hasExceptions ? 'bg-[#9E3B3B]' : ($s->is_delayed ? 'bg-[#B06A2B]' : ($s->status === 'DELIVERED' ? 'bg-[#3D6B52]' : 'bg-[#141413]')) }}"
                                            style="width: {{ $s->status === 'DELIVERED' ? '100%' : ($s->status === 'IN_TRANSIT' ? '65%' : '15%') }}"
                                        ></div>
                                    </div>
                                    <div class="text-[10px] text-[#6B6760] truncate font-sans">
                                        {{ $orig->short_name ?? __('Origin') }} {{ __('to') }} {{ $dest->short_name ?? __('Destination') }}
                                    </div>
                                </div>
                            </td>

                            <!-- Arrival Date -->
                            <td class="py-3.5 px-3 font-mono text-xs text-[#4A4843] whitespace-nowrap">
                                {{ $s->estimated_arrival_at ? $s->estimated_arrival_at->format('M d, Y') : __('Confirmed') }}
                            </td>

                            <!-- Status Pill -->
                            <td class="py-3.5 px-3">
                                @php
                                    $ftEval = ($s->status !== 'DELIVERED' && $s->actual_arrival_at) ? app(\App\Services\FreeTimeService::class)->calculate($s) : null;
                                @endphp
                                @if($ftEval && $ftEval['is_over_limit'])
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-medium uppercase font-mono bg-[#FAF0F0] text-[#9E3B3B] border border-[#9E3B3B]/25" title="{{ $ftEval['badge_label'] }}">
                                        {{ __('Over free time (+:days d)', ['days' => $ftEval['days_over']]) }}
                                    </span>
                                @elseif($hasExceptions)
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-medium uppercase font-mono bg-[#FAF0F0] text-[#9E3B3B] border border-[#9E3B3B]/25">
                                        {{ __('Alert') }}
                                    </span>
                                @elseif($s->is_delayed)
                                    @if($s->status === 'DELIVERED')
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-medium uppercase font-mono bg-[#FBF4EC] text-[#9A4E1C] border border-[#B06A2B]/25">
                                            {{ __('Delivered late (+:hours h)', ['hours' => (int)$s->delay_hours]) }}
                                        </span>
                                    @else
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-medium uppercase font-mono bg-[#FBF4EC] text-[#9A4E1C] border border-[#B06A2B]/25">
                                            {{ __('Delayed (+:hours h)', ['hours' => (int)$s->delay_hours]) }}
                                        </span>
                                    @endif
                                @elseif($s->status === 'DELIVERED')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-medium uppercase font-mono bg-[#EEF4F0] text-[#3D6B52] border border-[#3D6B52]/20">
                                        {{ __('Delivered') }}
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-medium uppercase font-mono bg-[#FAF8F4] text-[#4A4843] border border-[#141413]/14">
                                        {{ $s->status_display_label }}
                                    </span>
                                @endif
                            </td>

                            <!-- Action Quick Link -->
                            <td class="py-3.5 px-2 text-right">
                                <a href="{{ route('shipments.show', $s) }}" class="p-2 rounded-lg hover:bg-[#EAE6DD] text-[#6B6760] hover:text-[#141413] inline-flex items-center justify-center min-w-[44px] min-h-[44px] transition-colors" aria-label="{{ __('View shipment :number', ['number' => $s->tracking_number]) }}" title="{{ __('Inspect consignment') }}">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-[#6B6760]">{{ __('No freight activities found.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Row 6: Lower Secondary Context (Free-Time Attention, Weather, Currency, News) -->
    @if(isset($overFreeTimeShipments) && $overFreeTimeShipments->isNotEmpty())
        <!-- Attention List: Shipments Exceeding Terminal Free-Time Dwell Limit (Clean white hairline card with brick left accent) -->
        <div class="p-5 rounded-xl bg-white border border-[#141413]/12 border-l-[3px] border-l-[#9E3B3B] space-y-3 font-sans">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-[#141413]/10">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-[#9E3B3B]"></span>
                    <h2 class="text-sm font-medium text-[#141413] tracking-tight">
                        {{ $overFreeTimeShipments->count() === 1 ? __('Terminal dwell attention • :count consignment exceeds free-time limit', ['count' => $overFreeTimeShipments->count()]) : __('Terminal dwell attention • :count consignments exceed free-time limit', ['count' => $overFreeTimeShipments->count()]) }}
                    </h2>
                </div>
                <span class="text-[11px] font-mono text-[#9E3B3B]">
                    {{ __('Standard free time: :days days', ['days' => (int) (\App\Models\Setting::get('free_days_after_arrival') ?? 5)]) }}
                </span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                @foreach($overFreeTimeShipments as $ofs)
                    @php
                        $eval = $ofs->free_time_eval ?? app(\App\Services\FreeTimeService::class)->calculate($ofs);
                        $refParts = $ofs->formatted_reference_parts;
                    @endphp
                    <div class="p-3.5 rounded-lg bg-[#FAF8F4] border border-[#141413]/10 flex flex-col justify-between space-y-2">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="flex items-center gap-1.5">
                                    <a href="{{ route('shipments.show', $ofs) }}" class="font-mono font-medium text-xs text-[#141413] hover:text-[#9A4E1C] transition-colors">
                                        {{ $ofs->tracking_number }}
                                    </a>
                                    <x-mode-badge :mode="$ofs->transport_mode ?? 'SEA'" size="xs" />
                                </div>
                                <span class="text-[11px] text-[#6B6760] block font-sans mt-0.5">
                                    {{ $ofs->carrier->name ?? __('Carrier') }} &bull; {{ $ofs->originLocation->short_name ?? __('Origin') }} {{ __('to') }} {{ $ofs->destinationLocation->short_name ?? __('Destination') }} ({{ $ofs->originLocation->display_code ?? 'ORI' }} &rarr; {{ $ofs->destinationLocation->display_code ?? 'DST' }})
                                </span>
                            </div>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-medium font-mono bg-[#FAF0F0] text-[#9E3B3B] border border-[#9E3B3B]/25 whitespace-nowrap">
                                {{ __('+:days d over limit', ['days' => $eval['days_over']]) }}
                            </span>
                        </div>

                        <div class="text-[11px] font-mono text-[#4A4843] flex flex-wrap items-center gap-x-3 gap-y-0.5">
                            @foreach($refParts as $part)
                                <span><span class="text-[#6B6760]">{{ __($part['label']) }}:</span> {{ __($part['value']) }}</span>
                            @endforeach
                        </div>

                        <div class="flex items-center justify-between pt-1.5 border-t border-[#141413]/8 text-[10px] font-mono text-[#6B6760]">
                            <span>{{ __('Arrived :date', ['date' => $eval['arrival_at']?->format('M d, Y')]) }}</span>
                            <a href="{{ route('shipments.show', $ofs) }}" class="text-[#9A4E1C] hover:underline font-sans font-medium">
                                {{ __('Details') }} &rarr;
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Secondary Utility Strip: Location Weather, Currency Converter, Freight News -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start font-sans">
        <!-- 1. Location Weather Widget -->
        @php
            $selectedPort = $weatherPorts[0] ?? [
                'city' => 'Singapore',
                'facility_title' => 'Port',
                'code' => 'SGSIN',
                'code_type' => 'UN/LOCODE',
                'unlocode' => 'SGSIN',
                'weather' => [
                    'temperature_c' => 31.5,
                    'condition' => 'Clear & Sunny',
                    'wind_kph' => 14.5,
                    'humidity' => 68,
                ],
            ];
        @endphp
        <div class="p-5 rounded-xl bg-white border border-[#141413]/12 space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-[#141413]/10">
                <span class="text-xs font-medium text-[#141413]">{{ __('Location weather') }}</span>
                <div class="flex items-center gap-1.5">
                    <x-data-source-badge :source="$selectedPort['data_source'] ?? 'live'" />
                    @if(isset($selectedPort['weather']['recorded_at']) && $selectedPort['weather']['recorded_at'])
                        <span class="text-[10px] text-[#6B6760]">
                            {{ __('Updated :time', ['time' => \Carbon\Carbon::parse($selectedPort['weather']['recorded_at'])->format('H:i')]) }}
                        </span>
                    @endif
                    <a href="{{ route('weather.index') }}" class="text-[10px] font-medium px-2 py-0.5 rounded bg-[#FAF8F4] border border-[#141413]/12 hover:border-[#9A4E1C] text-[#141413] transition inline-flex items-center gap-1" title="{{ __('Open location weather hub') }}">
                        <span>{{ __('Hub') }}</span>
                        <span>&rarr;</span>
                    </a>
                </div>
            </div>

            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-medium text-[#141413]">{{ $selectedPort['city'] ?? 'Singapore' }}</h3>
                        <span class="text-[11px] text-[#6B6760] font-mono" title="{{ $selectedPort['code_type'] ?? 'UN/LOCODE' }}: {{ $selectedPort['code'] ?? $selectedPort['unlocode'] ?? 'SGSIN' }}">{{ __($selectedPort['facility_title'] ?? 'Port') }} &bull; {{ $selectedPort['code'] ?? $selectedPort['unlocode'] ?? 'SGSIN' }}</span>
                    </div>
                    <div class="text-right">
                        <span class="font-display text-3xl font-normal text-[#141413] tabular-nums">
                            {{ $selectedPort['weather']['temperature_c'] ?? '31.5' }}°C
                        </span>
                        <span class="text-xs text-[#4A4843] block">
                            {{ $selectedPort['weather']['condition'] ?? 'Clear & Sunny' }}
                        </span>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2 text-xs text-[#4A4843] pt-3 border-t border-[#141413]/10">
                    <div>{{ __('Wind speed:') }} <span class="font-medium text-[#141413] font-mono">{{ $selectedPort['weather']['wind_kph'] ?? '14.5' }} km/h</span></div>
                    <div>{{ __('Relative humidity:') }} <span class="font-medium text-[#141413] font-mono">{{ $selectedPort['weather']['humidity'] ?? '68' }}%</span></div>
                </div>
                <p class="text-[10px] text-[#6B6760]">{{ __('Context only, not a delay prediction.') }}</p>
            </div>
        </div>

        <!-- 2. Two-Way Global Currency Converter Widget -->
        <div class="p-5 rounded-xl bg-white border border-[#141413]/12 space-y-3.5">
            <div class="flex items-center justify-between pb-3 border-b border-[#141413]/10">
                <span class="text-xs font-medium text-[#141413]">{{ __('Currency converter') }}</span>
                <div class="flex items-center gap-1.5">
                    <x-data-source-badge :source="$currencyData['data_source'] ?? 'live'" />
                    @if(isset($currencyData['time_last_update_utc']) && $currencyData['time_last_update_utc'])
                        <span class="text-[10px] text-[#6B6760]">
                            {{ __('Updated :time', ['time' => \Carbon\Carbon::parse($currencyData['time_last_update_utc'])->format('H:i')]) }}
                        </span>
                    @endif
                    <a href="{{ route('currency.index') }}" class="text-[10px] text-[#9A4E1C] hover:underline font-medium" title="{{ __('Open full currency converter') }}">
                        {{ __('Full rates') }} &rarr;
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-5 gap-2 items-center">
                <input
                    type="number"
                    id="two-way-amount"
                    aria-label="{{ __('Currency amount') }}"
                    value="1000"
                    oninput="calculateTwoWayCurrency()"
                    class="col-span-2 px-3 py-2 rounded-lg bg-[#FAF8F4] border border-[#141413]/15 text-[#141413] text-xs tabular-nums focus:outline-none focus:border-[#9A4E1C] font-mono min-h-[44px]"
                >
                <select
                    id="two-way-from"
                    aria-label="{{ __('From currency') }}"
                    onchange="calculateTwoWayCurrency()"
                    class="col-span-1 px-1 py-2 rounded-lg bg-[#FAF8F4] border border-[#141413]/15 text-[#141413] text-xs font-mono focus:outline-none focus:border-[#9A4E1C] min-h-[44px]"
                >
                    <option value="USD" selected>USD</option>
                    <option value="EUR">EUR</option>
                    <option value="INR">INR</option>
                    <option value="IDR">IDR</option>
                    <option value="SGD">SGD</option>
                    <option value="AED">AED</option>
                </select>

                <button
                    type="button"
                    aria-label="{{ __('Swap currencies') }}"
                    onclick="swapCurrencies()"
                    class="col-span-1 p-2 rounded-lg bg-[#141413] hover:bg-[#9A4E1C] text-[#F3F1EC] transition-colors flex items-center justify-center font-medium min-h-[44px] cursor-pointer"
                    title="{{ __('Swap currencies') }}"
                >
                    &rlarr;
                </button>

                <select
                    id="two-way-to"
                    aria-label="{{ __('To currency') }}"
                    onchange="calculateTwoWayCurrency()"
                    class="col-span-1 px-1 py-2 rounded-lg bg-[#FAF8F4] border border-[#141413]/15 text-[#141413] text-xs font-mono focus:outline-none focus:border-[#9A4E1C] min-h-[44px]"
                >
                    <option value="IDR" selected>IDR</option>
                    <option value="USD">USD</option>
                    <option value="EUR">EUR</option>
                    <option value="INR">INR</option>
                    <option value="SGD">SGD</option>
                    <option value="AED">AED</option>
                </select>
            </div>

            <div class="p-3 rounded-lg bg-[#FAF8F4] border border-[#141413]/10 flex items-center justify-between">
                <span class="text-xs text-[#4A4843]">{{ __('Converted amount:') }}</span>
                <span id="two-way-result" class="text-sm font-medium font-mono text-[#9A4E1C] tabular-nums">
                    {{ $currencyData['formatted_result'] ?? 'N/A' }}
                </span>
            </div>
        </div>

        <!-- 3. Live Freight News Feed -->
        <div class="p-5 rounded-xl bg-white border border-[#141413]/12 space-y-3.5 font-sans">
            <div class="flex items-center justify-between pb-3 border-b border-[#141413]/10">
                <span class="text-xs font-medium text-[#141413]">{{ __('Freight news') }}</span>
                <div class="flex items-center gap-1.5">
                    <x-data-source-badge :source="$news[0]['data_source'] ?? 'live'" />
                    @if(isset($news[0]['published_at']) && $news[0]['published_at'])
                        <span class="text-[10px] text-[#6B6760]">
                            {{ __('Updated :time', ['time' => \Carbon\Carbon::parse($news[0]['published_at'])->format('H:i')]) }}
                        </span>
                    @endif
                    <a href="{{ route('news.index') }}" class="text-[10px] text-[#9A4E1C] hover:underline font-medium" title="{{ __('Open all freight news') }}">
                        {{ __('All news') }} &rarr;
                    </a>
                </div>
            </div>
            <div class="divide-y divide-[#141413]/10 max-h-56 overflow-y-auto pr-1">
                @forelse(array_slice($news, 0, 4) as $n)
                    <div class="py-2.5 first:pt-0 last:pb-0 flex items-center gap-3 group">
                        <img
                            src="{{ $n['thumbnail'] ?? asset('images/news-placeholder.svg') }}"
                            alt=""
                            width="80"
                            height="64"
                            class="w-16 h-12 rounded-md object-cover flex-shrink-0 bg-[#FAF8F4] border border-[#141413]/10 group-hover:opacity-90 transition"
                            loading="lazy"
                            onerror="this.onerror=null;this.src='{{ asset('images/news-placeholder.svg') }}';"
                        >
                        <div class="min-w-0 flex-1 space-y-1">
                            <div class="flex items-center justify-between gap-1">
                                <div class="flex items-center gap-1.5 min-w-0">
                                    <span class="text-[10px] font-medium text-[#9A4E1C] truncate max-w-[110px]" title="{{ $n['source'] ?? 'Freight Wire' }}">
                                        {{ $n['source'] ?? 'Freight Wire' }}
                                    </span>
                                    @if(!empty($n['is_relevant']))
                                        <span class="px-1.5 py-0.5 rounded text-[9px] font-medium bg-[#FAF8F4] text-[#4A4843] border border-[#141413]/12">
                                            {{ __('Related') }}
                                        </span>
                                    @endif
                                </div>
                                <span class="text-[10px] text-[#6B6760] flex-shrink-0">
                                    {{ \Carbon\Carbon::parse($n['published_at'])->diffForHumans(null, true) }}
                                </span>
                            </div>
                            <a href="{{ $n['url'] ?? '#' }}" target="_blank" rel="noopener noreferrer" class="text-xs font-medium text-[#141413] hover:text-[#9A4E1C] transition-colors line-clamp-2 block leading-snug" title="{{ $n['headline'] }}">
                                {{ $n['headline'] }}
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-4 text-xs text-[#6B6760]">{{ __('No news feeds available') }}</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

{{-- Global Payload for window.__CARGOTRACE__ --}}
<script>
    window.__CARGOTRACE__ = {
        maritimeGlobe: {
            globe3dId: 'globe-3d-canvas',
            map2dId: 'globe-2d-canvas',
            options: {
                dataUrl: '{{ route('dashboard.map-data') }}',
                initialData: @json($mapData),
                shipments: @json($mapData['shipments']),
                locations: @json($mapData['locations'])
            }
        },
        dashboardCharts: {
            statusCounts: @json($statusCounts),
            totalCount: {{ $totalShipments }},
            carrierStats: @json($carrierStats),
            trendData: @json($trendData),
            exceptionCounts: @json($exceptionCounts)
        }
    };

    // Client-side Two-Way Currency Calculator with Live API Fallback
    const currencyRates = Object.assign({
        'USD': 1.0,
        'EUR': 0.92,
        'INR': 84.0,
        'IDR': 15873.0,
        'SGD': 1.34,
        'CNY': 7.23,
        'AUD': 1.52,
        'AED': 3.67
    }, @json($rates ?? []));

    let currencyFetchDebounce = null;

    function calculateTwoWayCurrency() {
        const amount = parseFloat(document.getElementById('two-way-amount').value) || 0;
        const from = document.getElementById('two-way-from').value;
        const to = document.getElementById('two-way-to').value;

        const rateFrom = currencyRates[from] || 1.0;
        const rateTo = currencyRates[to] || 1.0;

        // Instant optimistic preview client-side:
        const instantResult = (amount / rateFrom) * rateTo;
        const formatted = instantResult.toLocaleString(undefined, {
            minimumFractionDigits: to === 'IDR' ? 0 : 2,
            maximumFractionDigits: to === 'IDR' ? 0 : 2
        });
        document.getElementById('two-way-result').textContent = `${to === 'IDR' ? 'Rp ' : ''}${formatted} ${to}`;

        // Debounced live conversion query to /api/currency/convert
        clearTimeout(currencyFetchDebounce);
        currencyFetchDebounce = setTimeout(() => {
            fetch(`/api/currency/convert?from=${encodeURIComponent(from)}&to=${encodeURIComponent(to)}&amount=${encodeURIComponent(amount)}`)
                .then(res => res.ok ? res.json() : null)
                .then(json => {
                    const data = json && json.data ? json.data : json;
                    if (data && (data.formatted_result || data.formatted_converted)) {
                        document.getElementById('two-way-result').textContent = data.formatted_result || data.formatted_converted;
                        if (data.rates_snapshot) {
                            Object.assign(currencyRates, data.rates_snapshot);
                        }
                    }
                })
                .catch(() => {
                    // Fail silently, preserving optimistic client-side value
                });
        }, 300);
    }

    function swapCurrencies() {
        const fromSel = document.getElementById('two-way-from');
        const toSel = document.getElementById('two-way-to');
        const tmp = fromSel.value;
        fromSel.value = toSel.value;
        toSel.value = tmp;
        calculateTwoWayCurrency();
    }

    // Filter Maritime / Freight Activities Table by Search Input
    function filterActivitiesTable() {
        const query = (document.getElementById('activities-search-input').value || '').toLowerCase();
        const rows = document.querySelectorAll('#activities-table tbody tr');
        rows.forEach(r => {
            const text = r.textContent.toLowerCase();
            r.style.display = text.includes(query) ? '' : 'none';
        });
    }

    // Map Filter Tabs (All, Sea, Air, Road, Delayed, Exceptions)
    function setMapFilter(filterKey) {
        if (window.CargoTrace && window.CargoTrace.setMapFilter) {
            return window.CargoTrace.setMapFilter(filterKey);
        }
        return null;
    }
</script>
@endsection
