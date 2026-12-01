@extends('layouts.app')

@section('content')
<div class="p-6 sm:p-8 space-y-8 max-w-[1600px] mx-auto">
    <!-- 1. Header & Filter Toolbar -->
    <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-6 pb-6 border-b theme-border">
        <div>
            <div class="flex flex-wrap items-center gap-2.5 mb-2">
                @if($isCustomer)
                    <span class="text-xs font-mono font-medium px-2.5 py-0.5 rounded-full bg-[#EAE6DD]/80 text-[#9A4E1C] border border-[#9A4E1C]/20">
                        {{ __('Customer consignments scope') }}
                    </span>
                @else
                    <span class="text-xs font-mono font-medium px-2.5 py-0.5 rounded-full bg-[#EAE6DD]/80 text-[#9A4E1C] border border-[#9A4E1C]/20">
                        {{ __('Fleet-wide operations scope') }}
                    </span>
                @endif
                <span class="text-xs theme-text-muted font-mono">
                    {{ __('Window: :from to :to', ['from' => $from->format('M d, Y'), 'to' => $to->format('M d, Y')]) }}
                </span>
            </div>
            <h1 class="font-display text-2xl sm:text-3xl font-normal theme-heading tracking-[-0.02em]">
                @if($isCustomer)
                    {{ __('Consignment analytics summary') }}
                @else
                    {{ __('Operations and fleet analytics') }}
                @endif
            </h1>
            <p class="text-xs sm:text-sm theme-text-secondary mt-1 max-w-3xl">
                @if($isCustomer)
                    {{ __('Performance indicators, carrier reliability, and corridor metrics for your contracted sea, air, and road shipments.') }}
                @else
                    {{ __('Carrier reliability metrics, corridor delay variance, weekly throughput, and exception resolution velocity across multimodal operations.') }}
                @endif
            </p>
        </div>

        <!-- Date Range Filter Form -->
        <form method="GET" action="{{ route('analytics.index') }}" class="flex flex-wrap items-center gap-3 p-3 rounded-xl theme-card border theme-border">
            <div class="flex items-center gap-2">
                <label for="filter-from" class="text-xs font-medium theme-text-secondary">{{ __('From') }}</label>
                <input
                    type="date"
                    id="filter-from"
                    name="from"
                    value="{{ $from->toDateString() }}"
                    class="px-2.5 py-1.5 rounded-lg theme-input border theme-border text-xs font-mono focus:outline-none focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30"
                />
            </div>

            <div class="flex items-center gap-2">
                <label for="filter-to" class="text-xs font-medium theme-text-secondary">{{ __('To') }}</label>
                <input
                    type="date"
                    id="filter-to"
                    name="to"
                    value="{{ $to->toDateString() }}"
                    class="px-2.5 py-1.5 rounded-lg theme-input border theme-border text-xs font-mono focus:outline-none focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30"
                />
            </div>

            <div class="flex items-center gap-2">
                <button
                    type="submit"
                    class="px-3.5 py-1.5 rounded-lg text-xs font-medium bg-[#141413] hover:bg-[#9A4E1C] text-[#F3F1EC] transition-colors duration-150 focus:outline-none focus:ring-1 focus:ring-[#9A4E1C]/40 cursor-pointer"
                >
                    {{ __('Apply filter') }}
                </button>
                <a
                    href="{{ route('analytics.index') }}"
                    title="{{ __('Reset to default 90 days') }}"
                    class="px-3 py-1.5 rounded-lg text-xs font-medium theme-card-elevated border theme-border theme-text-secondary hover:theme-heading hover:bg-[#EAE6DD] transition-colors duration-150"
                >
                    {{ __('Reset') }}
                </a>
            </div>
        </form>
    </div>

    <!-- Quick Date Range Presets -->
    <div class="flex flex-wrap items-center gap-2 text-xs theme-text-secondary">
        <span class="font-medium mr-1">{{ __('Quick presets:') }}</span>
        @php
            $today = \Carbon\Carbon::now()->toDateString();
            $d30 = \Carbon\Carbon::now()->subDays(30)->toDateString();
            $d90 = \Carbon\Carbon::now()->subDays(90)->toDateString();
            $d180 = \Carbon\Carbon::now()->subDays(180)->toDateString();
            $ytd = \Carbon\Carbon::now()->startOfYear()->toDateString();
        @endphp
        <a href="{{ route('analytics.index', ['from' => $d30, 'to' => $today]) }}" class="px-2.5 py-1 rounded-lg theme-card border theme-border hover:theme-heading hover:border-[#141413]/30 transition-colors">{{ __('Last 30 days') }}</a>
        <a href="{{ route('analytics.index', ['from' => $d90, 'to' => $today]) }}" class="px-2.5 py-1 rounded-lg theme-card border theme-border hover:theme-heading hover:border-[#141413]/30 transition-colors">{{ __('Last 90 days') }}</a>
        <a href="{{ route('analytics.index', ['from' => $d180, 'to' => $today]) }}" class="px-2.5 py-1 rounded-lg theme-card border theme-border hover:theme-heading hover:border-[#141413]/30 transition-colors">{{ __('Last 180 days') }}</a>
        <a href="{{ route('analytics.index', ['from' => $ytd, 'to' => $today]) }}" class="px-2.5 py-1 rounded-lg theme-card border theme-border hover:theme-heading hover:border-[#141413]/30 transition-colors">{{ __('Year to date') }}</a>
    </div>

    <!-- 2. High-Level KPI Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- KPI 1: Total Shipments & On-Time Rate -->
        <div class="p-5 rounded-xl theme-card border theme-border flex flex-col justify-between">
            <span class="text-xs font-medium theme-text-secondary">{{ __('Total shipments') }}</span>
            <div class="flex items-baseline justify-between mt-2">
                <div class="font-display text-3xl font-normal tracking-[-0.02em] theme-heading tabular-nums">
                    {{ number_format($summary['total_shipments']) }}
                </div>
                <div class="text-xs font-medium font-mono px-2 py-0.5 rounded-full {{ $summary['on_time_rate'] >= 80 ? 'bg-[#EEF4F0] text-[#3D6B52] border border-[#3D6B52]/20' : 'bg-[#FBF4EC] text-[#9A4E1C] border border-[#B06A2B]/25' }}">
                    {{ __(':rate% on-time', ['rate' => $summary['on_time_rate']]) }}
                </div>
            </div>
            <div class="mt-2 text-xs theme-text-muted flex items-center justify-between">
                <span>{{ __(':count on-time', ['count' => number_format($summary['on_time_count'])]) }}</span>
                <span>{{ __(':count delayed', ['count' => number_format($summary['delayed_count'])]) }}</span>
            </div>
        </div>

        <!-- KPI 2: Average Delay Hours -->
        <div class="p-5 rounded-xl theme-card border theme-border flex flex-col justify-between">
            <span class="text-xs font-medium theme-text-secondary">{{ __('Average delay (delayed cargo)') }}</span>
            <div class="flex items-baseline justify-between mt-2">
                <div class="font-display text-3xl font-normal tracking-[-0.02em] theme-heading tabular-nums">
                    {{ $summary['avg_delay_hours'] }}<span class="text-sm font-normal theme-text-muted font-sans ml-1">{{ __('hours') }}</span>
                </div>
                @if($summary['delayed_count'] > 0)
                    <span class="text-[11px] font-medium font-mono px-2 py-0.5 rounded-full bg-[#FBF4EC] text-[#9A4E1C] border border-[#B06A2B]/25">
                        {{ __(':count delayed consignments', ['count' => $summary['delayed_count']]) }}
                    </span>
                @else
                    <span class="text-[11px] font-medium font-mono px-2 py-0.5 rounded-full bg-[#EEF4F0] text-[#3D6B52] border border-[#3D6B52]/20">
                        {{ __('Zero delays') }}
                    </span>
                @endif
            </div>
            <div class="mt-2 text-xs theme-text-muted">
                {{ __('Calculated across delayed consignments in range') }}
            </div>
        </div>

        <!-- KPI 3: Cargo Valuation & Volume -->
        <div class="p-5 rounded-xl theme-card border theme-border flex flex-col justify-between">
            <span class="text-xs font-medium theme-text-secondary">{{ __('Total cargo valuation') }}</span>
            <div class="flex items-baseline justify-between mt-2">
                <div class="font-display text-3xl font-normal tracking-[-0.02em] theme-heading tabular-nums">
                    ${{ number_format($summary['total_value_usd'] / 1000, 0) }}k <span class="text-xs font-normal theme-text-muted font-sans">USD</span>
                </div>
                <span class="text-xs font-medium font-mono px-2 py-0.5 rounded-full bg-[#FAF8F4] text-[#4A4843] border border-[#141413]/14">
                    {{ number_format($summary['total_volume_cbm'], 0) }} CBM
                </span>
            </div>
            <div class="mt-2 text-xs theme-text-muted">
                {{ __('Converted to USD at transaction rates') }}
            </div>
        </div>

        <!-- KPI 4: Exceptions Raised & Resolution -->
        @php
            $unresolvedExceptions = ($summary['open_exceptions'] ?? 0) + ($summary['investigating_exceptions'] ?? 0);
        @endphp
        <div class="p-5 rounded-xl theme-card border theme-border flex flex-col justify-between">
            <span class="text-xs font-medium theme-text-secondary">{{ __('Exceptions logged') }}</span>
            <div class="flex items-baseline justify-between mt-2">
                <div class="font-display text-3xl font-normal tracking-[-0.02em] theme-heading tabular-nums">
                    {{ number_format($summary['total_exceptions']) }}
                </div>
                @if($unresolvedExceptions > 0)
                    <span class="text-xs font-medium font-mono px-2 py-0.5 rounded-full bg-[#FAF0F0] text-[#9E3B3B] border border-[#9E3B3B]/25">
                        {{ __(':count open / investigating', ['count' => $unresolvedExceptions]) }}
                    </span>
                @else
                    <span class="text-xs font-medium font-mono px-2 py-0.5 rounded-full bg-[#EEF4F0] text-[#3D6B52] border border-[#3D6B52]/20">
                        {{ __('All resolved') }}
                    </span>
                @endif
            </div>
            <div class="mt-2 text-xs theme-text-muted flex items-center justify-between">
                <span>{{ __(':count resolved', ['count' => number_format($summary['resolved_exceptions'])]) }}</span>
                <span>{{ $resolutionTime['overall_avg_hours'] !== null ? __(':hours h avg resolution', ['hours' => $resolutionTime['overall_avg_hours']]) : __('No resolutions') }}</span>
            </div>
        </div>
    </div>

    @if(!$summary['has_data'])
        <!-- Empty State When No Data in Range -->
        <div class="p-12 rounded-xl theme-card border theme-border text-center flex flex-col items-center justify-center my-8">
            <div class="w-14 h-14 rounded-xl theme-card-elevated border theme-border flex items-center justify-center theme-text-muted mb-4">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                </svg>
            </div>
            <h3 class="font-display text-xl font-normal theme-heading">{{ __('No shipment activity found in selected date range') }}</h3>
            <p class="text-xs sm:text-sm theme-text-secondary mt-1.5 max-w-md">
                {{ __('There are no consignments or exception events recorded between :from and :to. Try widening the filter or resetting to the last 90 days.', ['from' => $from->format('M d, Y'), 'to' => $to->format('M d, Y')]) }}
            </p>
            <div class="mt-5">
                <a
                    href="{{ route('analytics.index', ['from' => $d90, 'to' => $today]) }}"
                    class="inline-flex items-center px-5 py-2 rounded-full text-xs font-medium bg-[#141413] hover:bg-[#9A4E1C] text-[#F3F1EC] transition-colors"
                >
                    {{ __('Reset to last 90 days') }}
                </a>
            </div>
        </div>
    @else
        <!-- 3. Section 1: Carrier On-Time Performance (Chart + Accessible Table) -->
        <div class="p-6 rounded-xl theme-card border theme-border space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b theme-border">
                <div>
                    <h2 class="font-display text-lg sm:text-xl font-normal tracking-[-0.015em] theme-heading">{{ __('Carrier reliability and on-time performance') }}</h2>
                    <p class="text-xs theme-text-secondary mt-0.5">
                        {{ __('Performance aggregates by sea, air, and road carriers operating across active corridors.') }}
                    </p>
                </div>
                <a
                    href="{{ route('analytics.export', ['table' => 'carriers', 'from' => $from->toDateString(), 'to' => $to->toDateString()]) }}"
                    class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium theme-card-elevated border theme-border theme-heading hover:bg-[#EAE6DD] transition-colors self-start sm:self-auto"
                >
                    <svg class="w-3.5 h-3.5 text-[#9A4E1C]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    <span>{{ __('Export CSV') }}</span>
                </a>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <!-- Chart Container (Left col-span-5) -->
                <div class="lg:col-span-5 space-y-2">
                    <div class="h-64 sm:h-72 w-full">
                        <canvas id="analyticsCarrierChart"></canvas>
                    </div>
                    <p class="text-[11px] theme-text-muted text-center">
                        {{ __('Color indicator: sage for 85%+ on-time, charcoal for 70%-84%, ochre under 70%.') }}
                    </p>
                </div>

                <!-- Accessible Data Table (Right col-span-7) -->
                <div class="lg:col-span-7 overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <caption class="sr-only">{{ __('Carrier on-time performance statistics table') }}</caption>
                        <thead>
                            <tr class="border-b theme-border theme-text-secondary">
                                <th scope="col" class="py-2.5 px-3 font-semibold uppercase tracking-wider font-mono text-[10px]">{{ __('Code') }}</th>
                                <th scope="col" class="py-2.5 px-3 font-semibold">{{ __('Carrier name') }}</th>
                                <th scope="col" class="py-2.5 px-3 font-semibold text-right">{{ __('Shipments') }}</th>
                                <th scope="col" class="py-2.5 px-3 font-semibold text-right">{{ __('On-time') }}</th>
                                <th scope="col" class="py-2.5 px-3 font-semibold text-right">{{ __('Delayed') }}</th>
                                <th scope="col" class="py-2.5 px-3 font-semibold text-right">{{ __('Rate') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y theme-border">
                            @forelse($carrierPerformance as $carrier)
                                <tr class="hover:bg-[#FAF8F4] transition-colors">
                                    <td class="py-2.5 px-3 font-mono font-medium text-[#9A4E1C]">
                                        {{ $carrier->carrier_code }}
                                    </td>
                                    <th scope="row" class="py-2.5 px-3 font-medium theme-heading">
                                        {{ $carrier->carrier_name }}
                                    </th>
                                    <td class="py-2.5 px-3 text-right font-mono theme-heading tabular-nums">
                                        {{ number_format($carrier->total_shipments) }}
                                    </td>
                                    <td class="py-2.5 px-3 text-right font-mono text-[#3D6B52] font-medium tabular-nums">
                                        {{ number_format($carrier->on_time_count) }}
                                    </td>
                                    <td class="py-2.5 px-3 text-right font-mono tabular-nums {{ $carrier->delayed_count > 0 ? 'text-[#9A4E1C] font-medium' : 'theme-text-muted' }}">
                                        {{ number_format($carrier->delayed_count) }}
                                    </td>
                                    <td class="py-2.5 px-3 text-right">
                                        <span class="inline-block px-2 py-0.5 rounded-full font-mono font-medium text-[10px] tabular-nums {{ $carrier->on_time_rate >= 85 ? 'bg-[#EEF4F0] text-[#3D6B52] border border-[#3D6B52]/20' : ($carrier->on_time_rate >= 70 ? 'bg-[#FAF8F4] text-[#4A4843] border border-[#141413]/14' : 'bg-[#FBF4EC] text-[#9A4E1C] border border-[#B06A2B]/25') }}">
                                            {{ $carrier->on_time_rate }}%
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-4 text-center theme-text-muted">{{ __('No carrier records available.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- 4. Section 2: 12-Week Shipment Throughput & Transit Reliability (Chart + Table) -->
        <div class="p-6 rounded-xl theme-card border theme-border space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b theme-border">
                <div>
                    <h2 class="font-display text-lg sm:text-xl font-normal tracking-[-0.015em] theme-heading">{{ __('12-week throughput and performance trend') }}</h2>
                    <p class="text-xs theme-text-secondary mt-0.5">
                        {{ __('Weekly consignment creations comparing on-time arrivals against transit delays.') }}
                    </p>
                </div>
                <a
                    href="{{ route('analytics.export', ['table' => 'weekly', 'from' => $from->toDateString(), 'to' => $to->toDateString()]) }}"
                    class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium theme-card-elevated border theme-border theme-heading hover:bg-[#EAE6DD] transition-colors self-start sm:self-auto"
                >
                    <svg class="w-3.5 h-3.5 text-[#9A4E1C]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    <span>{{ __('Export CSV') }}</span>
                </a>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <!-- Weekly Chart (Left col-span-6) -->
                <div class="lg:col-span-6 space-y-2">
                    <div class="h-64 sm:h-72 w-full">
                        <canvas id="analyticsWeeklyChart"></canvas>
                    </div>
                    <p class="text-[11px] theme-text-muted text-center">
                        {{ __('Stacked columns represent total weekly consignment creations (sage: on-time, ochre: delayed).') }}
                    </p>
                </div>

                <!-- Accessible Weekly Table (Right col-span-6) -->
                <div class="lg:col-span-6 overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <caption class="sr-only">{{ __('12-week shipment throughput data table') }}</caption>
                        <thead>
                            <tr class="border-b theme-border theme-text-secondary">
                                <th scope="col" class="py-2.5 px-3 font-semibold">{{ __('Week period') }}</th>
                                <th scope="col" class="py-2.5 px-3 font-semibold text-right">{{ __('Volume') }}</th>
                                <th scope="col" class="py-2.5 px-3 font-semibold text-right">{{ __('On-time') }}</th>
                                <th scope="col" class="py-2.5 px-3 font-semibold text-right">{{ __('Delayed') }}</th>
                                <th scope="col" class="py-2.5 px-3 font-semibold text-right">{{ __('Rate') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y theme-border font-mono tabular-nums">
                            @foreach($weeklyTrend as $week)
                                <tr class="hover:bg-[#FAF8F4] transition-colors">
                                    <th scope="row" class="py-2 px-3 font-sans font-medium theme-heading">
                                        {{ $week['week'] }}
                                    </th>
                                    <td class="py-2 px-3 text-right theme-heading font-semibold">
                                        {{ number_format($week['total']) }}
                                    </td>
                                    <td class="py-2 px-3 text-right text-[#3D6B52]">
                                        {{ number_format($week['on_time']) }}
                                    </td>
                                    <td class="py-2 px-3 text-right {{ $week['delayed'] > 0 ? 'text-[#9A4E1C]' : 'theme-text-muted' }}">
                                        {{ number_format($week['delayed']) }}
                                    </td>
                                    <td class="py-2 px-3 text-right font-sans">
                                        <span class="inline-block px-1.5 py-0.5 rounded text-[10px] font-mono font-medium {{ $week['total'] == 0 ? 'theme-text-muted' : ($week['on_time_rate'] >= 80 ? 'text-[#3D6B52]' : 'text-[#9A4E1C]') }}">
                                            {{ $week['total'] > 0 ? $week['on_time_rate'].'%' : '-' }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- 5. Section 3: Exceptions Distribution & Resolution Velocity -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            <!-- Exceptions by Category (col-span-7) -->
            <div class="lg:col-span-7 p-6 rounded-xl theme-card border theme-border space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b theme-border">
                    <div>
                        <h2 class="font-display text-lg sm:text-xl font-normal tracking-[-0.015em] theme-heading">{{ __('Exceptions by operational category') }}</h2>
                        <p class="text-xs theme-text-secondary mt-0.5">
                            {{ __('Frequency and severity classifications logged across customs, weather, and terminal points.') }}
                        </p>
                    </div>
                    <a
                        href="{{ route('analytics.export', ['table' => 'exceptions', 'from' => $from->toDateString(), 'to' => $to->toDateString()]) }}"
                        class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium theme-card-elevated border theme-border theme-heading hover:bg-[#EAE6DD] transition-colors self-start sm:self-auto"
                    >
                        <svg class="w-3.5 h-3.5 text-[#9A4E1C]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        <span>{{ __('Export CSV') }}</span>
                    </a>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-12 gap-6 items-center">
                    <div class="sm:col-span-5 h-56 w-full">
                        <canvas id="analyticsExceptionChart"></canvas>
                    </div>

                    <div class="sm:col-span-7 overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <caption class="sr-only">{{ __('Exceptions distribution table by type') }}</caption>
                            <thead>
                                <tr class="border-b theme-border theme-text-secondary">
                                    <th scope="col" class="py-2 px-2.5 font-semibold">{{ __('Category') }}</th>
                                    <th scope="col" class="py-2 px-2.5 font-semibold text-right">{{ __('Count') }}</th>
                                    <th scope="col" class="py-2 px-2.5 font-semibold text-center">{{ __('Severity') }}</th>
                                    <th scope="col" class="py-2 px-2.5 font-semibold text-right">{{ __('Status') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y theme-border">
                                @forelse($exceptionsByType as $ex)
                                    <tr class="hover:bg-[#FAF8F4] transition-colors">
                                        <th scope="row" class="py-2 px-2.5 font-medium theme-heading">
                                            {{ __($ex->label) }}
                                        </th>
                                        <td class="py-2 px-2.5 text-right font-mono font-semibold theme-heading tabular-nums">
                                            {{ $ex->count }}
                                        </td>
                                        <td class="py-2 px-2.5 text-center">
                                            <span class="inline-flex gap-1 text-[10px] font-mono">
                                                @if($ex->low_count > 0)<span class="px-1.5 py-0.5 rounded bg-[#FAF8F4] text-[#4A4843] border border-[#141413]/14" title="{{ __('Low severity') }}">{{ $ex->low_count }}L</span>@endif
                                                @if($ex->medium_count > 0)<span class="px-1.5 py-0.5 rounded bg-[#FBF4EC] text-[#9A4E1C] border border-[#B06A2B]/25 font-medium" title="{{ __('Medium severity') }}">{{ $ex->medium_count }}M</span>@endif
                                                @if($ex->high_count > 0)<span class="px-1.5 py-0.5 rounded bg-[#FAF0F0] text-[#9E3B3B] border border-[#9E3B3B]/25 font-medium" title="{{ __('High severity') }}">{{ $ex->high_count }}H</span>@endif
                                            </span>
                                        </td>
                                        <td class="py-2 px-2.5 text-right font-mono text-[11px]">
                                            @if($ex->open_count > 0)
                                                <span class="text-[#9E3B3B] font-medium">{{ __(':count open', ['count' => $ex->open_count]) }}</span>
                                            @elseif($ex->investigating_count > 0)
                                                <span class="text-[#9A4E1C] font-medium">{{ __(':count inv.', ['count' => $ex->investigating_count]) }}</span>
                                            @else
                                                <span class="text-[#3D6B52]">{{ __('all resolved') }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="py-4 text-center theme-text-muted">{{ __('No exception records in range.') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Average Resolution Velocity (col-span-5) -->
            <div class="lg:col-span-5 p-6 rounded-xl theme-card border theme-border flex flex-col justify-between space-y-6">
                <div>
                    <div class="flex items-center justify-between pb-4 border-b theme-border">
                        <div>
                            <h2 class="font-display text-lg sm:text-xl font-normal tracking-[-0.015em] theme-heading">{{ __('Resolution velocity') }}</h2>
                            <p class="text-xs theme-text-secondary mt-0.5">
                                {{ __('Mean duration to clear and resolve incident tickets.') }}
                            </p>
                        </div>
                        <a
                            href="{{ route('analytics.export', ['table' => 'resolution', 'from' => $from->toDateString(), 'to' => $to->toDateString()]) }}"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-medium theme-card-elevated border theme-border theme-heading hover:bg-[#EAE6DD] transition-colors"
                        >
                            <svg class="w-3.5 h-3.5 text-[#9A4E1C]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                            <span>CSV</span>
                        </a>
                    </div>

                    <div class="mt-4 p-4 rounded-xl theme-card-elevated border theme-border flex items-center justify-between">
                        <div>
                            <span class="text-xs theme-text-secondary font-medium">{{ __('Mean resolution time') }}</span>
                            <div class="font-display text-2xl font-normal tracking-[-0.02em] theme-heading tabular-nums mt-0.5">
                                {{ $resolutionTime['overall_avg_hours'] !== null ? __(':hours hours', ['hours' => $resolutionTime['overall_avg_hours']]) : __('No resolved items') }}
                            </div>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-xs font-mono font-medium bg-[#EEF4F0] text-[#3D6B52] border border-[#3D6B52]/20">
                            {{ __(':count resolved', ['count' => $resolutionTime['resolved_total']]) }}
                        </span>
                    </div>

                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <caption class="sr-only">{{ __('Average resolution time per exception type') }}</caption>
                            <thead>
                                <tr class="border-b theme-border theme-text-secondary">
                                    <th scope="col" class="py-2 px-2.5 font-semibold">{{ __('Incident type') }}</th>
                                    <th scope="col" class="py-2 px-2.5 font-semibold text-right">{{ __('Resolved') }}</th>
                                    <th scope="col" class="py-2 px-2.5 font-semibold text-right">{{ __('Avg (h)') }}</th>
                                    <th scope="col" class="py-2 px-2.5 font-semibold text-right">{{ __('Max (h)') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y theme-border font-mono tabular-nums">
                                @forelse($resolutionTime['by_type'] as $row)
                                    <tr class="hover:bg-[#FAF8F4] transition-colors">
                                        <th scope="row" class="py-2 px-2.5 font-sans font-medium theme-heading">
                                            {{ __($row->label) }}
                                        </th>
                                        <td class="py-2 px-2.5 text-right text-[#3D6B52]">
                                            {{ $row->resolved_count }}
                                        </td>
                                        <td class="py-2 px-2.5 text-right font-semibold theme-heading">
                                            {{ $row->avg_hours }}h
                                        </td>
                                        <td class="py-2 px-2.5 text-right theme-text-muted">
                                            {{ $row->max_hours }}h
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="py-4 text-center font-sans theme-text-muted">{{ __('No resolution events recorded in range.') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="text-[11px] theme-text-muted border-t theme-border pt-3">
                    {{ __('Calculated from initial timestamp of detection to formal resolver sign-off.') }}
                </div>
            </div>
        </div>

        <!-- 6. Section 4: Shipping Lanes & Transit Delay Performance (Chart + Table) -->
        <div class="p-6 rounded-xl theme-card border theme-border space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b theme-border">
                <div>
                    <h2 class="font-display text-lg sm:text-xl font-normal tracking-[-0.015em] theme-heading">{{ __('Freight lanes and delay variance') }}</h2>
                    <p class="text-xs theme-text-secondary mt-0.5">
                        {{ __('Corridor routing metrics comparing scheduled arrivals to actual hub arrivals across sea, air, and road lanes.') }}
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a
                        href="{{ route('analytics.export', ['table' => 'top_delayed', 'from' => $from->toDateString(), 'to' => $to->toDateString()]) }}"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium theme-card-elevated border theme-border theme-heading hover:bg-[#EAE6DD] transition-colors"
                    >
                        <svg class="w-3.5 h-3.5 text-[#9A4E1C]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        <span>{{ __('Export top delayed') }}</span>
                    </a>
                    <a
                        href="{{ route('analytics.export', ['table' => 'lanes', 'from' => $from->toDateString(), 'to' => $to->toDateString()]) }}"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium theme-card-elevated border theme-border theme-heading hover:bg-[#EAE6DD] transition-colors"
                    >
                        <svg class="w-3.5 h-3.5 text-[#9A4E1C]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        <span>{{ __('Export all lanes') }}</span>
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <!-- Top 5 Delayed Lanes Chart (Left col-span-5) -->
                <div class="lg:col-span-5 space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium theme-heading">{{ __('Top 5 delayed corridors') }}</span>
                        <span class="text-[11px] theme-text-muted">{{ __('Average delay hours') }}</span>
                    </div>
                    <div class="h-64 sm:h-72 w-full">
                        <canvas id="analyticsLaneChart"></canvas>
                    </div>
                    <p class="text-[11px] theme-text-muted text-center">
                        {{ __('Corridors identified with highest mean delay hours.') }}
                    </p>
                </div>

                <!-- Comprehensive Lanes Table (Right col-span-7) -->
                <div class="lg:col-span-7 overflow-x-auto max-h-[380px] overflow-y-auto pr-1">
                    <table class="w-full text-left border-collapse text-xs">
                        <caption class="sr-only">{{ __('All shipping lane performance statistics table') }}</caption>
                        <thead class="sticky top-0 theme-card z-10">
                            <tr class="border-b theme-border theme-text-secondary">
                                <th scope="col" class="py-2.5 px-3 font-semibold uppercase tracking-wider font-mono text-[10px]">{{ __('Corridor') }}</th>
                                <th scope="col" class="py-2.5 px-3 font-semibold">{{ __('Origin & destination') }}</th>
                                <th scope="col" class="py-2.5 px-3 font-semibold text-right">{{ __('Shipments') }}</th>
                                <th scope="col" class="py-2.5 px-3 font-semibold text-right">{{ __('On-time') }}</th>
                                <th scope="col" class="py-2.5 px-3 font-semibold text-right">{{ __('Avg delay') }}</th>
                                <th scope="col" class="py-2.5 px-3 font-semibold text-right">{{ __('Max delay') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y theme-border">
                            @forelse($laneDelays as $lane)
                                <tr class="hover:bg-[#FAF8F4] transition-colors">
                                    <td class="py-2.5 px-3 font-mono font-medium text-[#9A4E1C] whitespace-nowrap">
                                        {{ $lane->lane_label }}
                                    </td>
                                    <th scope="row" class="py-2.5 px-3 font-medium theme-heading text-[11px] whitespace-nowrap">
                                        {{ $lane->origin_name }} &rarr; {{ $lane->destination_name }}
                                    </th>
                                    <td class="py-2.5 px-3 text-right font-mono theme-heading font-semibold tabular-nums">
                                        {{ number_format($lane->total_shipments) }}
                                    </td>
                                    <td class="py-2.5 px-3 text-right font-mono tabular-nums">
                                        <span class="inline-block px-1.5 py-0.5 rounded text-[10px] font-medium {{ $lane->on_time_rate >= 80 ? 'text-[#3D6B52]' : 'text-[#9A4E1C]' }}">
                                            {{ $lane->on_time_rate }}%
                                        </span>
                                    </td>
                                    <td class="py-2.5 px-3 text-right font-mono tabular-nums {{ $lane->avg_delay_hours > 0 ? 'text-[#9A4E1C] font-medium' : 'theme-text-muted' }}">
                                        {{ $lane->avg_delay_hours }}h
                                    </td>
                                    <td class="py-2.5 px-3 text-right font-mono theme-text-muted tabular-nums">
                                        {{ $lane->max_delay_hours }}h
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-4 text-center theme-text-muted">{{ __('No lane transit records in range.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
</div>

<script>
    window.__CARGOTRACE__ = window.__CARGOTRACE__ || {};
    window.__CARGOTRACE__.analyticsCharts = {
        carrierChartData: @json($carrierChartData),
        weeklyChartData: @json($weeklyChartData),
        exceptionChartData: @json($exceptionChartData),
        laneChartData: @json($laneChartData)
    };
</script>
@endsection
