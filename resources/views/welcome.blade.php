@extends('layouts.guest')
@section('has-locale-switcher', '1')

@section('content')
@php
    $feat = $featuredShipment ?? $activeShipments->first();
    $heroImage = config('cargotrace.hero_images.dark')
        ?: (file_exists(public_path('images/hero-sunset-terminal.jpg'))
            ? 'images/hero-sunset-terminal.jpg'
            : 'images/hero-port.webp');
    $currentLocale = app()->getLocale();
    $preferredSamples = ['CTG-SEA-2026-00189', 'CTG-SEA-2026-00244', 'CTG-AIR-2026-00678'];
    $sampleTrackingNumbers = \App\Models\Shipment::whereIn('tracking_number', $preferredSamples)
        ->pluck('tracking_number')
        ->sortBy(fn ($num) => array_search($num, $preferredSamples, true))
        ->values();
    if ($sampleTrackingNumbers->isEmpty()) {
        $sampleTrackingNumbers = $activeShipments->take(3)->pluck('tracking_number')->values();
    }

    $seaLow = $modeThresholds['SEA']['low'] ?? 12;
    $seaMed = $modeThresholds['SEA']['medium'] ?? 48;
    $airLow = $modeThresholds['AIR']['low'] ?? 4;
    $airMed = $modeThresholds['AIR']['medium'] ?? 12;
    $roadLow = $modeThresholds['ROAD']['low'] ?? 6;
    $roadMed = $modeThresholds['ROAD']['medium'] ?? 24;
@endphp

<div class="relative min-h-screen bg-[#F3F1EC] text-[#141413] font-sans overflow-x-hidden selection:bg-[#9A4E1C] selection:text-[#F3F1EC]">
    <!-- Editorial Single-Row Header (Warm Stone, Quiet Chrome, No Theme Toggle) -->
    <header class="sticky top-0 z-50 bg-[#F3F1EC]/95 backdrop-blur-sm border-b border-[#141413]/10">
        <div class="max-w-[1360px] mx-auto px-4 sm:px-8 lg:px-12">
            <div class="flex items-center justify-between h-16 sm:h-20 gap-4">
                <!-- Brand Wordmark -->
                <a href="{{ route('welcome') }}" class="inline-flex items-center gap-2.5 group min-w-0 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#9A4E1C]">
                    <x-brand-logo size="sm" variant="ink" />
                    <span class="font-display text-lg sm:text-xl font-medium tracking-[-0.02em] text-[#141413] whitespace-nowrap">
                        {{ config('app.name', 'Nusa Freight') }}
                    </span>
                </a>

                <!-- Centered Minimal Navigation -->
                <nav class="hidden lg:flex items-center gap-8 text-[13px] font-normal text-[#4A4843]" aria-label="{{ __('Main Navigation') }}">
                    <a href="#corridors" class="hover:text-[#141413] transition-colors py-2">{{ __('Freight modes') }}</a>
                    <a href="#record" class="hover:text-[#141413] transition-colors py-2">{{ __('Timeline') }}</a>
                    <a href="#network" class="hover:text-[#141413] transition-colors py-2">{{ __('Network map') }}</a>
                    <a href="#standards" class="hover:text-[#141413] transition-colors py-2">{{ __('Standards') }}</a>
                </nav>

                <!-- Right Controls: Inline Locale Switcher + Primary Portal Link -->
                <div class="flex items-center gap-3 sm:gap-5 shrink-0">
                    <div role="group" aria-label="{{ __('Language switcher') }}" class="inline-flex items-center gap-1 text-xs font-mono">
                        <a
                            href="{{ route('locale.switch', 'en') }}"
                            lang="en"
                            hreflang="en"
                            @if($currentLocale === 'en') aria-current="true" @endif
                            aria-label="{{ __('Switch language to English') }}"
                            class="min-h-[44px] px-1.5 inline-flex items-center transition-colors {{ $currentLocale === 'en' ? 'text-[#141413] font-medium underline underline-offset-4 decoration-[#9A4E1C]' : 'text-[#6B6760] hover:text-[#141413]' }}"
                        >EN</a>
                        <span class="text-[#141413]/25" aria-hidden="true">/</span>
                        <a
                            href="{{ route('locale.switch', 'id') }}"
                            lang="id"
                            hreflang="id"
                            @if($currentLocale === 'id') aria-current="true" @endif
                            aria-label="{{ __('Switch language to Indonesian') }}"
                            class="min-h-[44px] px-1.5 inline-flex items-center transition-colors {{ $currentLocale === 'id' ? 'text-[#141413] font-medium underline underline-offset-4 decoration-[#9A4E1C]' : 'text-[#6B6760] hover:text-[#141413]' }}"
                        >ID</a>
                    </div>

                    @auth
                        <a href="{{ route('dashboard') }}" aria-label="{{ __('Sign In / Portal') }}" class="hidden sm:inline-flex items-center justify-center min-h-[44px] px-5 rounded-full text-[13px] font-medium bg-[#141413] text-[#F3F1EC] hover:bg-[#9A4E1C] transition-colors whitespace-nowrap">
                            {{ __('Open the portal') }}
                        </a>
                    @else
                        <a href="{{ route('login') }}" aria-label="{{ __('Sign In / Portal') }}" class="hidden sm:inline-flex items-center justify-center min-h-[44px] px-5 rounded-full text-[13px] font-medium bg-[#141413] text-[#F3F1EC] hover:bg-[#9A4E1C] transition-colors whitespace-nowrap">
                            {{ __('Open the portal') }}
                        </a>
                    @endauth

                    <!-- Mobile Menu Toggle -->
                    <button
                        type="button"
                        id="welcome-mobile-menu-toggle"
                        aria-expanded="false"
                        aria-controls="welcome-mobile-nav"
                        aria-label="{{ __('Open navigation menu') }}"
                        class="lg:hidden inline-flex items-center justify-center gap-1.5 min-h-[44px] px-3 rounded-full border border-[#141413]/15 text-[#141413] text-xs font-medium hover:border-[#141413]/40 transition-colors cursor-pointer"
                    >
                        <svg data-menu-icon="open" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M4 12h16M4 17h16"/>
                        </svg>
                        <svg data-menu-icon="close" class="w-4 h-4 shrink-0 hidden" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                        <span>{{ __('Menu') }}</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Mobile Navigation Drawer -->
        <nav id="welcome-mobile-nav" class="hidden lg:hidden border-t border-[#141413]/10 bg-[#F3F1EC] px-4 py-4 space-y-1" aria-label="{{ __('Main Navigation') }}">
            <a href="#corridors" class="flex items-center min-h-[44px] px-3 text-sm text-[#141413] hover:bg-[#141413]/5 rounded-md">{{ __('Freight modes') }}</a>
            <a href="#record" class="flex items-center min-h-[44px] px-3 text-sm text-[#141413] hover:bg-[#141413]/5 rounded-md">{{ __('Timeline') }}</a>
            <a href="#network" class="flex items-center min-h-[44px] px-3 text-sm text-[#141413] hover:bg-[#141413]/5 rounded-md">{{ __('Network map') }}</a>
            <a href="#standards" class="flex items-center min-h-[44px] px-3 text-sm text-[#141413] hover:bg-[#141413]/5 rounded-md">{{ __('Standards') }}</a>
            <div class="pt-3 mt-2 border-t border-[#141413]/10">
                @auth
                    <a href="{{ route('dashboard') }}" class="flex items-center justify-center min-h-[44px] w-full rounded-full text-sm font-medium bg-[#141413] text-[#F3F1EC]">
                        {{ __('Open the portal') }}
                    </a>
                @else
                    <a href="{{ route('login') }}" class="flex items-center justify-center min-h-[44px] w-full rounded-full text-sm font-medium bg-[#141413] text-[#F3F1EC]">
                        {{ __('Open the portal') }}
                    </a>
                @endauth
            </div>
        </nav>
    </header>

    <main id="main-content">
        <!-- 1. EDITORIAL HERO (Light Warm Stone Band, Centered Fraunces + Tracking Bar + Cargo Terminal Photo) -->
        <section class="pt-12 sm:pt-20 lg:pt-24 pb-0 bg-[#F3F1EC]">
            <div class="max-w-[1360px] mx-auto px-4 sm:px-8 lg:px-12">
                <div class="max-w-3xl mx-auto text-center space-y-5 sm:space-y-6">
                    <h1 class="font-display text-[32px] sm:text-5xl lg:text-[62px] font-normal tracking-[-0.025em] text-[#141413] leading-[1.08]">
                        {{ __('Multimodal cargo logistics, tracked from origin to delivery') }}
                    </h1>
                    <p class="text-sm sm:text-base text-[#4A4843] max-w-xl mx-auto leading-relaxed">
                        {{ __('Monitor ocean containers, air waybills, and road haulage across every handover with rule-based ETA and recorded shipment updates.') }}
                    </p>
                </div>

                <!-- Centered Public Tracking Form -->
                <div class="max-w-xl mx-auto mt-8 sm:mt-11">
                    <form
                        action="javascript:void(0);"
                        onsubmit="if(window.handlePublicTrack){window.handlePublicTrack();}else{var q=document.getElementById('public-track-input').value.trim();if(q){window.location.href='/track/'+encodeURIComponent(q);}}"
                        class="space-y-2.5"
                        novalidate
                    >
                        <label for="public-track-input" class="sr-only">
                            {{ __('Track by consignment, container, AWB or plate') }}
                        </label>
                        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 p-1.5 rounded-xl bg-white border border-[#141413]/14 focus-within:border-[#9A4E1C] transition-colors">
                            <div class="relative flex-1 flex items-center">
                                <svg class="w-4 h-4 text-[#6B6760] ml-3 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.2-5.2m1.7-4.8a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z"/>
                                </svg>
                                <input
                                    type="text"
                                    id="public-track-input"
                                    aria-describedby="public-track-error"
                                    value="{{ request('tracking') }}"
                                    placeholder="{{ __('Enter tracking number, container or AWB') }}"
                                    class="w-full min-h-[44px] px-3 py-2 bg-transparent text-[#141413] placeholder-[#6B6760] placeholder:font-sans placeholder:text-sm sm:placeholder:text-[13px] text-base sm:text-[13px] font-mono focus:outline-none"
                                >
                            </div>
                            <button
                                type="submit"
                                class="min-h-[44px] px-6 rounded-lg bg-[#141413] hover:bg-[#9A4E1C] active:scale-[0.99] text-[#F3F1EC] text-[13px] font-medium transition-colors cursor-pointer shrink-0"
                            >
                                {{ __('Track Shipment') }}
                            </button>
                        </div>
                        <p id="public-track-error" role="alert" class="hidden text-xs text-[#B91C1C] text-center">
                            {{ __('Enter a tracking number, container ID, or AWB to look up a consignment.') }}
                        </p>
                    </form>

                    @if($sampleTrackingNumbers->isNotEmpty())
                        <div class="mt-3 flex flex-wrap items-center justify-center gap-x-1.5 gap-y-1 text-xs text-[#6B6760]">
                            <span class="px-1">{{ __('Sample consignments:') }}</span>
                            @foreach($sampleTrackingNumbers as $sampleNum)
                                <button
                                    type="button"
                                    onclick="window.fillTrack ? window.fillTrack(@js($sampleNum)) : (window.location.href='/track/'+encodeURIComponent(@js($sampleNum)))"
                                    class="min-h-[44px] px-2.5 inline-flex items-center rounded-md font-mono text-xs text-[#4A4843] hover:text-[#9A4E1C] underline underline-offset-4 decoration-[#141413]/20 hover:decoration-[#9A4E1C] transition-colors cursor-pointer"
                                >
                                    {{ $sampleNum }}
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <!-- Wide Framed Cargo Terminal Photograph (Full-Width Editorial Anchor) -->
            <div class="mt-10 sm:mt-16 max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-10">
                <figure class="relative overflow-hidden rounded-t-xl sm:rounded-t-2xl bg-[#141413]">
                    <img
                        src="{{ asset($heroImage) }}"
                        alt="{{ __('Golden-hour container port terminal with gantry cranes and cargo vessels loading export shipments') }}"
                        width="1024"
                        height="571"
                        fetchpriority="high"
                        loading="eager"
                        decoding="sync"
                        class="w-full h-[240px] sm:h-[420px] lg:h-[540px] object-cover object-center block"
                    >
                    <figcaption class="sr-only">
                        {{ __('Container terminal operations supporting global multimodal freight corridors') }}
                    </figcaption>
                </figure>
            </div>
        </section>

        <!-- 2. DARK EDITORIAL BAND: MULTIMODAL CORRIDORS, 3-PHOTO STRIP & OPERATIONAL METRICS (#141413) -->
        <section id="corridors" class="bg-[#141413] text-[#F3F1EC] py-16 sm:py-24 lg:py-28">
            <div class="max-w-[1360px] mx-auto px-4 sm:px-8 lg:px-12 space-y-16 sm:space-y-24">
                <!-- Editorial Statement -->
                <div class="max-w-2xl mx-auto text-center space-y-5">
                    <h2 class="font-display text-3xl sm:text-5xl font-normal tracking-[-0.02em] leading-[1.12] text-[#F3F1EC]">
                        {{ __('More than a tracking number. Every handover across sea, air and road.') }}
                    </h2>
                    <p class="text-sm sm:text-[15px] text-[#B5B0A6] leading-relaxed">
                        {{ __('Nusa Freight records consignment progress at every handover point across sea, air, and road corridors.') }}
                    </p>
                    <p class="text-xs font-mono text-[#D4914A] pt-1">
                        {{ __('Containerized freight') }} &middot; {{ __('Industrial equipment') }} &middot; {{ __('Electronics') }} &middot; {{ __('Cold-chain cargo') }} &middot; {{ __('Bulk commodities') }}
                    </p>
                </div>

                <!-- 3-Column Multimodal Corridors with Uniform Editorial Photography Strip -->
                <div class="grid grid-cols-1 lg:grid-cols-3 border-t border-b border-[#F3F1EC]/12 divide-y lg:divide-y-0 lg:divide-x divide-[#F3F1EC]/12">
                    <!-- Sea Freight -->
                    <article class="py-8 lg:py-10 lg:px-8 space-y-5">
                        <figure class="relative aspect-[16/10] w-full overflow-hidden rounded-xl bg-[#1C1B19] border border-[#F3F1EC]/12">
                            <img
                                src="{{ asset('images/corridor-sea.jpg') }}"
                                alt="{{ __('Container vessel docked under port gantry cranes at sunset') }}"
                                width="1024"
                                height="682"
                                loading="lazy"
                                decoding="async"
                                class="w-full h-full object-cover object-[center_62%] block"
                            >
                        </figure>
                        <div class="flex items-center justify-between gap-3">
                            <div class="inline-flex items-center gap-2.5 text-[#F3F1EC]">
                                <x-mode-icon mode="SEA" class="w-4 h-4 text-[#D4914A] shrink-0" />
                                <h3 class="text-sm font-medium">{{ __('Sea Freight') }}</h3>
                            </div>
                            <span class="font-mono text-xs text-[#B5B0A6] tabular-nums">
                                {{ number_format($modeTotals['SEA'] ?? 0) }} {{ __('consignments') }}
                            </span>
                        </div>
                        <p class="text-sm text-[#B5B0A6] leading-relaxed">
                            {{ __('FCL and LCL container shipments routed across major international seaports with ISO 6346 container verification and bill of lading milestones.') }}
                        </p>
                        <div class="pt-3 border-t border-[#F3F1EC]/10 space-y-1">
                            <span class="text-xs text-[#8E897F] block">{{ __('Delay rule thresholds') }}</span>
                            <span class="font-mono text-xs text-[#F3F1EC] tabular-nums block">
                                {{ __('Low') }} {{ $seaLow }} h • {{ __('Medium') }} {{ $seaMed }} h • {{ __('High') }} &gt; {{ $seaMed }} h
                            </span>
                        </div>
                    </article>

                    <!-- Air Freight -->
                    <article class="py-8 lg:py-10 lg:px-8 space-y-5">
                        <figure class="relative aspect-[16/10] w-full overflow-hidden rounded-xl bg-[#1C1B19] border border-[#F3F1EC]/12">
                            <img
                                src="{{ asset('images/corridor-air.jpg') }}"
                                alt="{{ __('Cargo aircraft and ULD freight carts on airport apron at dusk') }}"
                                width="1024"
                                height="1024"
                                loading="lazy"
                                decoding="async"
                                class="w-full h-full object-cover object-[center_56%] block"
                            >
                        </figure>
                        <div class="flex items-center justify-between gap-3">
                            <div class="inline-flex items-center gap-2.5 text-[#F3F1EC]">
                                <x-mode-icon mode="AIR" class="w-4 h-4 text-[#D4914A] shrink-0" />
                                <h3 class="text-sm font-medium">{{ __('Air Freight') }}</h3>
                            </div>
                            <span class="font-mono text-xs text-[#B5B0A6] tabular-nums">
                                {{ number_format($modeTotals['AIR'] ?? 0) }} {{ __('consignments') }}
                            </span>
                        </div>
                        <p class="text-sm text-[#B5B0A6] leading-relaxed">
                            {{ __('Time-critical cargo, electronics, and palletized ULD shipments dispatched via 11-digit IATA air waybills across global airport cargo hubs.') }}
                        </p>
                        <div class="pt-3 border-t border-[#F3F1EC]/10 space-y-1">
                            <span class="text-xs text-[#8E897F] block">{{ __('Delay rule thresholds') }}</span>
                            <span class="font-mono text-xs text-[#F3F1EC] tabular-nums block">
                                {{ __('Low') }} {{ $airLow }} h • {{ __('Medium') }} {{ $airMed }} h • {{ __('High') }} &gt; {{ $airMed }} h
                            </span>
                        </div>
                    </article>

                    <!-- Road Freight -->
                    <article class="py-8 lg:py-10 lg:px-8 space-y-5">
                        <figure class="relative aspect-[16/10] w-full overflow-hidden rounded-xl bg-[#1C1B19] border border-[#F3F1EC]/12">
                            <img
                                src="{{ asset('images/corridor-road.jpg') }}"
                                alt="{{ __('Flatbed container haulage truck operating at Makassar container terminal') }}"
                                width="1024"
                                height="682"
                                loading="lazy"
                                decoding="async"
                                class="w-full h-full object-cover object-[center_70%] block"
                            >
                        </figure>
                        <div class="flex items-center justify-between gap-3">
                            <div class="inline-flex items-center gap-2.5 text-[#F3F1EC]">
                                <x-mode-icon mode="ROAD" class="w-4 h-4 text-[#D4914A] shrink-0" />
                                <h3 class="text-sm font-medium">{{ __('Road Freight') }}</h3>
                            </div>
                            <span class="font-mono text-xs text-[#B5B0A6] tabular-nums">
                                {{ number_format($modeTotals['ROAD'] ?? 0) }} {{ __('consignments') }}
                            </span>
                        </div>
                        <p class="text-sm text-[#B5B0A6] leading-relaxed">
                            {{ __('Overland container drayage, cross-border trucking, and regional depot transfers tracked with CMR consignment notes and fleet identifiers.') }}
                        </p>
                        <div class="pt-3 border-t border-[#F3F1EC]/10 space-y-1">
                            <span class="text-xs text-[#8E897F] block">{{ __('Delay rule thresholds') }}</span>
                            <span class="font-mono text-xs text-[#F3F1EC] tabular-nums block">
                                {{ __('Low') }} {{ $roadLow }} h • {{ __('Medium') }} {{ $roadMed }} h • {{ __('High') }} &gt; {{ $roadMed }} h
                            </span>
                        </div>
                    </article>
                </div>

                <!-- 4-Column Operational Metrics (Real Database Counts, Editorial Fraunces Numerals) -->
                <div class="space-y-8">
                    <div class="text-center">
                        <p class="text-sm text-[#B5B0A6]">
                            {{ __('Current records in the Nusa Freight database') }}
                        </p>
                    </div>
                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-y-8 gap-x-4 lg:gap-0 lg:divide-x divide-[#F3F1EC]/12 text-center">
                        <div class="px-2 sm:px-4 space-y-2">
                            <div class="font-display text-3xl sm:text-5xl font-normal text-[#F3F1EC] tabular-nums">
                                {{ number_format($totalShipments) }}
                            </div>
                            <div class="text-xs text-[#8E897F]">{{ __('Total consignments') }}</div>
                        </div>
                        <div class="px-2 sm:px-4 space-y-2">
                            <div class="font-display text-3xl sm:text-5xl font-normal text-[#F3F1EC] tabular-nums">
                                {{ number_format($activeShipments->count()) }}
                            </div>
                            <div class="text-xs text-[#8E897F]">{{ __('Active in transit') }}</div>
                        </div>
                        <div class="px-2 sm:px-4 space-y-2">
                            <div class="font-display text-3xl sm:text-5xl font-normal text-[#F3F1EC] tabular-nums">
                                {{ number_format($locations->count()) }}
                            </div>
                            <div class="text-xs text-[#8E897F]">{{ __('Ports, airports and depots') }}</div>
                        </div>
                        <div class="px-2 sm:px-4 space-y-2">
                            <div class="font-display text-3xl sm:text-5xl font-normal text-[#D4914A] tabular-nums">
                                {{ number_format($onTimePercentage, 1) }}%
                            </div>
                            <div class="text-xs text-[#8E897F]">{{ __('Delivered on schedule') }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 3. LIGHT EDITORIAL BAND: LIVE CONSIGNMENT RECORD & OPERATIONAL CAPABILITIES (#F3F1EC) -->
        <section id="record" class="bg-[#F3F1EC] text-[#141413] py-16 sm:py-24 lg:py-28 border-b border-[#141413]/10">
            <div class="max-w-[1360px] mx-auto px-4 sm:px-8 lg:px-12">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-16 items-start">
                    <!-- Left Column: Calm Editorial Narrative + 2x2 Hairline Capabilities -->
                    <div class="lg:col-span-5 space-y-10">
                        <div class="space-y-4">
                            <h2 class="font-display text-3xl sm:text-4xl lg:text-[42px] font-normal tracking-[-0.02em] leading-[1.12] text-[#141413]">
                                {{ __('Recorded checkpoints, rule-based ETA and buyer visibility') }}
                            </h2>
                            <p class="text-sm text-[#4A4843] leading-relaxed">
                                {{ __('Each consignment follows a strict status lifecycle from booking to delivery, with free-time detention windows and exception logging built in.') }}
                            </p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 border-t border-[#141413]/12">
                            <div class="py-5 sm:pr-6 border-b border-[#141413]/12 space-y-1.5">
                                <h3 class="text-sm font-medium text-[#141413]">{{ __('Automated ETA and delay rules') }}</h3>
                                <p class="text-xs text-[#4A4843] leading-relaxed">
                                    {{ __('Per-mode delay thresholds evaluate schedule variance and flag low, medium, or high delays automatically.') }}
                                </p>
                            </div>
                            <div class="py-5 sm:pl-6 sm:border-l border-b border-[#141413]/12 space-y-1.5">
                                <h3 class="text-sm font-medium text-[#141413]">{{ __('Port, airport and depot weather') }}</h3>
                                <p class="text-xs text-[#4A4843] leading-relaxed">
                                    {{ __('Destination weather snapshots alongside checkpoint logs help operators anticipate handling disruptions.') }}
                                </p>
                            </div>
                            <div class="py-5 sm:pr-6 border-b sm:border-b-0 border-[#141413]/12 space-y-1.5">
                                <h3 class="text-sm font-medium text-[#141413]">{{ __('Multi-currency FX valuation') }}</h3>
                                <p class="text-xs text-[#4A4843] leading-relaxed">
                                    {{ __('Cargo values recorded in origin currency and normalized to USD for consistent export reporting.') }}
                                </p>
                            </div>
                            <div class="py-5 sm:pl-6 sm:border-l border-[#141413]/12 space-y-1.5">
                                <h3 class="text-sm font-medium text-[#141413]">{{ __('Role-scoped workspace') }}</h3>
                                <p class="text-xs text-[#4A4843] leading-relaxed">
                                    {{ __('Dedicated views for administrators, logistics operators, and cargo customers under one policy layer.') }}
                                </p>
                            </div>
                        </div>

                        <div class="pt-1 flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-3 sm:gap-4">
                            @auth
                                <a href="{{ route('dashboard') }}" class="inline-flex items-center justify-center min-h-[44px] w-full sm:w-auto px-6 rounded-full text-[13px] font-medium bg-[#141413] text-[#F3F1EC] hover:bg-[#9A4E1C] transition-colors">
                                    {{ __('Open the portal') }}
                                </a>
                            @else
                                <a href="{{ route('login') }}" class="inline-flex items-center justify-center min-h-[44px] w-full sm:w-auto px-6 rounded-full text-[13px] font-medium bg-[#141413] text-[#F3F1EC] hover:bg-[#9A4E1C] transition-colors">
                                    {{ __('Sign in') }}
                                </a>
                                <a href="{{ route('register') }}" class="inline-flex items-center justify-center min-h-[44px] w-full sm:w-auto px-5 rounded-full text-[13px] font-medium border border-[#141413]/20 text-[#141413] hover:border-[#141413] transition-colors">
                                    {{ __('Create shipper account') }}
                                </a>
                            @endauth
                        </div>
                    </div>

                    <!-- Right Column: Real Featured Consignment Record (Product Preview from DB) -->
                    <div class="lg:col-span-7">
                        @if($feat)
                            @php
                                $featMode = strtoupper((string) ($feat->transport_mode ?? $feat->carrier?->mode ?? 'SEA'));
                                $featEvents = $feat->trackingEvents->sortByDesc('occurred_at')->take(4);
                            @endphp
                            <div class="bg-white border border-[#141413]/12 rounded-2xl p-6 sm:p-8 space-y-7">
                                <!-- Manifest Header -->
                                <div class="flex flex-wrap items-start justify-between gap-4 pb-6 border-b border-[#141413]/10">
                                    <div class="space-y-1.5">
                                        <span class="text-xs text-[#6B6760] block">{{ __('Featured consignment record') }}</span>
                                        <div class="font-mono text-lg sm:text-xl font-medium text-[#141413]">
                                            {{ $feat->tracking_number }}
                                        </div>
                                        <div class="inline-flex items-center gap-2 text-xs text-[#4A4843]">
                                            <x-mode-icon :mode="$featMode" class="w-3.5 h-3.5 text-[#9A4E1C]" />
                                            <span>{{ $featMode === 'AIR' ? __('Air Freight') : ($featMode === 'ROAD' ? __('Road Freight') : __('Sea Freight')) }}</span>
                                            @if($feat->carrier)
                                                <span class="text-[#141413]/25" aria-hidden="true">&middot;</span>
                                                <span>{{ $feat->carrier->name }}</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="text-left sm:text-right space-y-1">
                                        <span class="inline-flex items-center gap-1.5 text-xs font-medium text-[#141413]">
                                            <span class="w-1.5 h-1.5 rounded-full {{ $feat->is_delayed ? 'bg-[#B06A2B]' : 'bg-[#3D6B52]' }}"></span>
                                            {{ $feat->status_display_label ?? $feat->status }}
                                        </span>
                                        <a href="{{ url('/track/'.$feat->tracking_number) }}" class="inline-flex items-center min-h-[44px] sm:min-h-0 sm:block text-xs font-medium text-[#9A4E1C] hover:underline underline-offset-4">
                                            {{ __('View public tracking page') }}
                                        </a>
                                    </div>
                                </div>

                                <!-- Route Strip -->
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4 pb-6 border-b border-[#141413]/10 divide-y sm:divide-y-0 divide-[#141413]/8">
                                    <div class="space-y-0.5 pt-3 first:pt-0 sm:pt-0">
                                        <span class="text-xs text-[#6B6760] block">{{ __('Origin') }}</span>
                                        <span class="font-mono text-sm font-medium text-[#141413] block">
                                            {{ $feat->originLocation?->display_code ?? 'IDJKT' }}
                                        </span>
                                        <span class="text-xs text-[#4A4843] block truncate">
                                            {{ $feat->originLocation?->name ?? __('Origin hub') }}
                                        </span>
                                    </div>
                                    <div class="space-y-0.5 pt-3 sm:pt-0">
                                        <span class="text-xs text-[#6B6760] block">{{ __('Current checkpoint') }}</span>
                                        <span class="font-mono text-sm font-medium text-[#9A4E1C] block">
                                            {{ $feat->currentLocation?->display_code ?? $feat->originLocation?->display_code ?? 'IN TRANSIT' }}
                                        </span>
                                        <span class="text-xs text-[#4A4843] block truncate">
                                            {{ $feat->currentLocation?->name ?? __('In transit') }}
                                        </span>
                                    </div>
                                    <div class="space-y-0.5 pt-3 sm:pt-0 sm:text-right">
                                        <span class="text-xs text-[#6B6760] block">{{ __('Destination') }}</span>
                                        <span class="font-mono text-sm font-medium text-[#141413] block">
                                            {{ $feat->destinationLocation?->display_code ?? 'NLRTM' }}
                                        </span>
                                        <span class="text-xs text-[#4A4843] block truncate">
                                            {{ $feat->destinationLocation?->name ?? __('Destination hub') }}
                                        </span>
                                    </div>
                                </div>

                                <!-- Checkpoint Log -->
                                <div class="space-y-4">
                                    <h3 class="text-xs font-medium text-[#6B6760]">{{ __('Recent recorded checkpoints') }}</h3>
                                    @if($featEvents->isNotEmpty())
                                        <ol class="divide-y divide-[#141413]/8">
                                            @foreach($featEvents as $index => $event)
                                                <li class="py-3 first:pt-0 last:pb-0 flex flex-col sm:flex-row sm:items-baseline justify-between gap-1 sm:gap-4">
                                                    <div class="flex items-baseline gap-2.5 min-w-0">
                                                        <span class="w-1.5 h-1.5 rounded-full shrink-0 translate-y-[-1px] {{ $index === 0 ? 'bg-[#9A4E1C]' : 'bg-[#141413]/25' }}"></span>
                                                        <div class="min-w-0">
                                                            <span class="text-sm font-medium text-[#141413] block">{{ $event->title }}</span>
                                                            @if($event->location)
                                                                <span class="text-xs text-[#6B6760]">
                                                                    {{ $event->location->name }}
                                                                    @if($event->location->display_code)
                                                                        (<span class="font-mono">{{ $event->location->display_code }}</span>)
                                                                    @endif
                                                                </span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                    <time class="font-mono text-xs text-[#6B6760] shrink-0 tabular-nums">
                                                        {{ $event->occurred_at?->format('M d, Y H:i') }}
                                                    </time>
                                                </li>
                                            @endforeach
                                        </ol>
                                    @else
                                        <p class="text-xs text-[#6B6760]">{{ __('No checkpoint events recorded yet for this consignment.') }}</p>
                                    @endif
                                </div>
                            </div>
                        @else
                            <div class="bg-white border border-[#141413]/12 rounded-2xl p-8 text-center space-y-2">
                                <p class="text-sm font-medium text-[#141413]">{{ __('No active consignments recorded yet') }}</p>
                                <p class="text-xs text-[#6B6760]">{{ __('Sign in to register the first consignment and generate its public tracking timeline.') }}</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        <!-- 4. DARK EDITORIAL BAND: GLOBAL TRADE NETWORK MAP (#141413) -->
        <section id="network" class="bg-[#141413] text-[#F3F1EC] py-16 sm:py-24 lg:py-28 border-b border-[#F3F1EC]/10">
            <div class="max-w-[1360px] mx-auto px-4 sm:px-8 lg:px-12 space-y-10">
                <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
                    <div class="space-y-3 max-w-2xl">
                        <h2 class="font-display text-3xl sm:text-5xl font-normal tracking-[-0.02em] text-[#F3F1EC] leading-[1.1]">
                            {{ __('Global freight network') }}
                        </h2>
                        <p class="text-sm text-[#B5B0A6] leading-relaxed">
                            {{ __('Sea, air, and road corridors connecting origin terminals with international seaports, cargo airports, and regional depots.') }}
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-x-6 gap-y-2 text-xs text-[#B5B0A6]">
                        <div class="inline-flex items-center gap-1.5">
                            <x-mode-icon mode="SEA" class="w-4 h-4 text-[#D4914A]" />
                            <span>{{ __('Sea') }}</span>
                        </div>
                        <div class="inline-flex items-center gap-1.5">
                            <x-mode-icon mode="AIR" class="w-4 h-4 text-[#D4914A]" />
                            <span>{{ __('Air') }}</span>
                        </div>
                        <div class="inline-flex items-center gap-1.5">
                            <x-mode-icon mode="ROAD" class="w-4 h-4 text-[#D4914A]" />
                            <span>{{ __('Road') }}</span>
                        </div>
                        <span class="hidden sm:inline text-[#F3F1EC]/20" aria-hidden="true">|</span>
                        <span class="font-mono tabular-nums">
                            {{ __('Active:') }} <strong class="text-[#F3F1EC] font-medium">{{ count($activeShipments) }}</strong>
                        </span>
                        <span class="font-mono tabular-nums">
                            {{ __('Hubs:') }} <strong class="text-[#F3F1EC] font-medium">{{ count($locations) }}</strong>
                        </span>
                    </div>
                </div>

                <!-- Interactive Leaflet Corridor Map -->
                <div class="relative rounded-2xl overflow-hidden border border-[#F3F1EC]/12 bg-[#141413]">
                    <div id="landing-world-map" class="w-full h-[320px] sm:h-[440px] lg:h-[520px] z-10 bg-[#141413]"></div>
                    @if(empty($mapShipments))
                        <div class="absolute inset-0 z-20 flex items-center justify-center p-6 pointer-events-none">
                            <div class="px-4 py-3 rounded-lg bg-[#1C1B19] border border-[#F3F1EC]/14 text-xs text-[#B5B0A6]">
                                {{ __('No active route corridors are mapped yet.') }}
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </section>

        <!-- 5. CLOSING EDITORIAL CTA BANNER (Warm Stone Stage Framing Docked Obsidian Split -> Footer) -->
        <section aria-labelledby="closing-cta-heading" class="bg-[#F3F1EC] pt-14 sm:pt-20 lg:pt-24 pb-0">
            <div class="max-w-[1360px] mx-auto px-4 sm:px-8 lg:px-12">
                <div class="rounded-t-2xl overflow-hidden bg-[#0F0F0E] border-t border-x border-[#141413]/12 grid grid-cols-1 lg:grid-cols-12">
                    <div class="order-2 lg:order-1 lg:col-span-5 p-6 sm:p-10 xl:p-14 flex flex-col justify-center gap-7 text-[#F3F1EC]">
                        <div class="space-y-4">
                            <h2 id="closing-cta-heading" class="font-display text-2xl sm:text-3xl lg:text-[36px] font-normal tracking-[-0.02em] leading-[1.14] text-[#F3F1EC]">
                                {{ __('Move every shipment with clearer operational context') }}
                            </h2>
                            <p class="text-sm text-[#B5B0A6] leading-relaxed">
                                {{ __('Coordinate bookings, checkpoint logs, exception workflows, and freight quotations for sea, air, and road consignments in one workspace.') }}
                            </p>
                        </div>
                        <div class="flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-3">
                            @auth
                                <a href="{{ route('dashboard') }}" class="inline-flex items-center justify-center min-h-[44px] px-6 rounded-full text-[13px] font-medium bg-[#F3F1EC] text-[#141413] hover:bg-[#D4914A] transition-colors">
                                    {{ __('Open operations dashboard') }}
                                </a>
                            @else
                                <a href="{{ route('login') }}" class="inline-flex items-center justify-center min-h-[44px] px-6 rounded-full text-[13px] font-medium bg-[#F3F1EC] text-[#141413] hover:bg-[#D4914A] transition-colors">
                                    {{ __('Sign in to portal') }}
                                </a>
                                <a href="{{ route('register') }}" class="inline-flex items-center justify-center min-h-[44px] px-5 rounded-full text-[13px] font-medium border border-[#F3F1EC]/20 text-[#F3F1EC] hover:border-[#F3F1EC]/50 transition-colors">
                                    {{ __('Create shipper account') }}
                                </a>
                            @endauth
                        </div>
                    </div>
                    <figure class="order-1 lg:order-2 lg:col-span-7 relative bg-[#141413] h-[280px] sm:h-[380px] lg:h-[500px]">
                        <img
                            src="{{ asset('images/closing-multimodal-port.jpg') }}"
                            alt="{{ __('Sunset over container shipping port with cargo vessel at berth and aircraft climbing overhead') }}"
                            width="685"
                            height="1024"
                            loading="lazy"
                            decoding="async"
                            class="w-full h-full object-cover object-[center_76%] lg:object-[center_78%] block"
                        >
                    </figure>
                </div>
            </div>
        </section>
    </main>

    <!-- 6. EDITORIAL DARK FOOTER (#0F0F0E) -->
    <footer id="standards" class="bg-[#0F0F0E] text-[#8E897F] pt-16 sm:pt-20 pb-10 border-t border-[#F3F1EC]/10">
        <div class="max-w-[1360px] mx-auto px-4 sm:px-8 lg:px-12 space-y-14">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-10">
                <!-- Scope Summary -->
                <div class="md:col-span-5 space-y-4">
                    <p class="font-display text-2xl font-normal text-[#F3F1EC] leading-snug max-w-sm">
                        {{ __('Global multimodal freight by sea, air and road') }}
                    </p>
                    <p class="text-xs text-[#B5B0A6] leading-relaxed max-w-md">
                        {{ __('Multimodal freight visibility and logistics operations platform managing ocean, air, and overland cargo from booking to final delivery.') }}
                    </p>
                    <p class="text-xs text-[#8E897F]">
                        {{ __('Individual University Web Programming Capstone Project') }} &middot; Laravel, Blade &amp; Tailwind CSS
                    </p>
                </div>

                <!-- Supported Standards (Hairline Table, No Boxy Cards) -->
                <div class="md:col-span-4 space-y-3">
                    <h3 class="text-xs font-medium text-[#F3F1EC]">{{ __('Supported logistics standards') }}</h3>
                    <dl class="divide-y divide-[#F3F1EC]/10 border-t border-b border-[#F3F1EC]/10 text-xs">
                        <div class="py-2.5 flex items-baseline justify-between gap-4">
                            <dt class="font-mono text-[#D4914A] shrink-0">ISO 6346</dt>
                            <dd class="text-[#B5B0A6] text-right">{{ __('Container check-digit validation') }}</dd>
                        </div>
                        <div class="py-2.5 flex items-baseline justify-between gap-4">
                            <dt class="font-mono text-[#D4914A] shrink-0">IATA AWB</dt>
                            <dd class="text-[#B5B0A6] text-right">{{ __('11-digit air waybill standard') }}</dd>
                        </div>
                        <div class="py-2.5 flex items-baseline justify-between gap-4">
                            <dt class="font-mono text-[#D4914A] shrink-0">UN/LOCODE</dt>
                            <dd class="text-[#B5B0A6] text-right">{{ __('Seaport and trade hub codes') }}</dd>
                        </div>
                        <div class="py-2.5 flex items-baseline justify-between gap-4">
                            <dt class="font-mono text-[#D4914A] shrink-0">CMR</dt>
                            <dd class="text-[#B5B0A6] text-right">{{ __('Overland consignment notes') }}</dd>
                        </div>
                    </dl>
                </div>

                <!-- Quick Navigation -->
                <div class="md:col-span-3 space-y-3">
                    <h3 class="text-xs font-medium text-[#F3F1EC]">{{ __('Quick navigation') }}</h3>
                    <ul class="space-y-0.5 sm:space-y-2 text-xs text-[#B5B0A6]">
                        <li><a href="#corridors" class="inline-flex items-center min-h-[44px] sm:min-h-0 sm:py-1 hover:text-[#F3F1EC] transition-colors">{{ __('Freight modes') }}</a></li>
                        <li><a href="#record" class="inline-flex items-center min-h-[44px] sm:min-h-0 sm:py-1 hover:text-[#F3F1EC] transition-colors">{{ __('Timeline') }}</a></li>
                        <li><a href="#network" class="inline-flex items-center min-h-[44px] sm:min-h-0 sm:py-1 hover:text-[#F3F1EC] transition-colors">{{ __('Network map') }}</a></li>
                        <li><a href="{{ route('login') }}" class="inline-flex items-center min-h-[44px] sm:min-h-0 sm:py-1 text-[#D4914A] hover:text-[#F3F1EC] transition-colors">{{ __('Sign in') }}</a></li>
                        <li><a href="{{ route('register') }}" class="inline-flex items-center min-h-[44px] sm:min-h-0 sm:py-1 hover:text-[#F3F1EC] transition-colors">{{ __('Create Shipper Account') }}</a></li>
                    </ul>
                </div>
            </div>

            <!-- Subtle Oversized Editorial Wordmark & Photo Credits -->
            <div class="pt-8 border-t border-[#F3F1EC]/10 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                    <div class="font-display text-3xl sm:text-5xl font-normal tracking-[-0.03em] text-[#F3F1EC]/90 leading-none">
                        {{ config('app.name', 'Nusa Freight') }}
                    </div>
                    <p class="text-xs text-[#8E897F]">
                        &copy; {{ date('Y') }} {{ config('app.name', 'Nusa Freight') }} &bull; {{ __('Global multimodal freight by sea, air and road') }}
                    </p>
                </div>
                <p class="text-[11px] text-[#8E897F]">
                    {{ __('Photography via Pexels: Matthis Volquardsen, Brett Sayles, Defrino Maasy, and Lucas Agustín.') }}
                </p>
            </div>
        </div>
    </footer>
</div>

{{-- Pass map configuration to client module --}}
<script>
    window.__CARGOTRACE__ = {
        worldMap: {
            containerId: 'landing-world-map',
            options: {
                shipments: @json($mapShipments),
                locations: @json($mapLocations ?? [])
            }
        }
    };
</script>
@endsection
