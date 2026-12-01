<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="map-tile-url" content="{{ config('cargotrace.map.tile_url') }}">
    <meta name="map-tile-attribution" content="{{ config('cargotrace.map.attribution') }}">

    <title>{{ $title ?? __('Nusa Freight: Global spice freight by sea, air and road') }}</title>

    <!-- Editorial Typography: Fraunces (Display), Inter (Interface), JetBrains Mono (Codes) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,400..500;1,9..144,400&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">

    <!-- Theme Initialization Script (Zero-Flicker, prefers-color-scheme fallback) -->
    <script>
        (function() {
            let theme = localStorage.getItem('cargotrace_theme');
            if (!theme) {
                theme = (window.matchMedia && window.matchMedia('(prefers-color-scheme: light)').matches) ? 'light' : 'dark';
            }
            document.documentElement.setAttribute('data-theme', theme);
            if (theme === 'light') {
                document.documentElement.classList.add('light');
                document.documentElement.classList.remove('dark');
            } else {
                document.documentElement.classList.add('dark');
                document.documentElement.classList.remove('light');
            }
        })();
    </script>

    <!-- Scripts & Styles via Vite (Inter, JetBrains Mono, Leaflet bundled) -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @stack('styles')
</head>
<body class="theme-page font-sans antialiased min-h-full flex flex-col selection:bg-blue-600 selection:text-white transition-colors duration-200">
    @if(!View::hasSection('has-locale-switcher'))
        <div class="fixed top-4 right-4 z-50">
            <x-locale-switcher size="sm" />
        </div>
    @endif

    @hasSection('auth-shell')
        @php
            $authHeroImage = config('cargotrace.hero_images.dark')
                ?: (file_exists(public_path('images/hero-sunset-terminal.jpg'))
                    ? 'images/hero-sunset-terminal.jpg'
                    : 'images/hero-port.webp');
            $currentLocale = app()->getLocale();
        @endphp

        <div class="min-h-screen grid grid-cols-1 lg:grid-cols-12 bg-[#F3F1EC] text-[#141413] font-sans selection:bg-[#9A4E1C] selection:text-[#F3F1EC]">
            <!-- Left Column: Warm Stone Editorial Form Surface -->
            <div class="lg:col-span-6 xl:col-span-5 flex flex-col justify-between min-h-screen px-5 sm:px-10 lg:px-12 xl:px-16 py-6 sm:py-8">
                <!-- Minimal Top Header (No Theme Toggle) -->
                <header class="flex items-center justify-between gap-3">
                    <a href="{{ route('welcome') }}" class="inline-flex items-center gap-2.5 group min-w-0 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#9A4E1C]">
                        <span class="w-7 h-7 rounded-sm bg-[#141413] text-[#F3F1EC] flex items-center justify-center shrink-0 transition-colors group-hover:bg-[#9A4E1C]">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M12 22L2 5h20L12 22zm0-4.5l6.5-11h-13l6.5 11z"/>
                            </svg>
                        </span>
                        <span class="font-display text-lg sm:text-xl font-medium tracking-[-0.02em] text-[#141413] whitespace-nowrap">
                            {{ config('app.name', 'Nusa Freight') }}
                        </span>
                    </a>

                    <div class="flex items-center gap-3 sm:gap-4 shrink-0">
                        <a href="{{ route('welcome') }}" aria-label="{{ __('Back to Portal') }}" class="inline-flex items-center gap-1.5 min-h-[44px] text-xs font-medium text-[#4A4843] hover:text-[#141413] transition-colors">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                            <span class="hidden sm:inline">{{ __('Back to Portal') }}</span>
                        </a>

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
                    </div>
                </header>

                <!-- Centered Editorial Form Area -->
                <main class="flex-1 flex items-center justify-center py-10 sm:py-12">
                    @yield('content')
                </main>

                <!-- Quiet Footer Attribution -->
                <footer class="pt-4 border-t border-[#141413]/10 text-xs text-[#6B6760] text-center lg:text-left">
                    <span>&copy; {{ date('Y') }} {{ config('app.name', 'Nusa Freight') }} &bull; {{ __('Global spice freight by sea, air and road') }}</span>
                </footer>
            </div>

            <!-- Right Column: Golden-Hour Maritime Terminal Photography (Desktop Split) -->
            <aside class="hidden lg:flex lg:col-span-6 xl:col-span-7 relative bg-[#141413] overflow-hidden flex-col justify-end p-12 xl:p-16" aria-label="{{ __('Container terminal operations supporting multimodal Indonesian spice exports') }}">
                <img
                    src="{{ asset($authHeroImage) }}"
                    alt="{{ __('Golden-hour container port terminal with gantry cranes and cargo vessels loading export shipments') }}"
                    width="1024"
                    height="571"
                    fetchpriority="high"
                    loading="eager"
                    decoding="sync"
                    class="absolute inset-0 w-full h-full object-cover object-center"
                >
                <div class="absolute inset-0 bg-gradient-to-t from-[#141413]/90 via-[#141413]/25 to-[#141413]/10 pointer-events-none" aria-hidden="true"></div>

                <div class="relative z-10 max-w-lg space-y-4 text-[#F3F1EC]">
                    <p class="font-mono text-xs text-[#D4914A]">IDJKT &middot; IDSUB &middot; IDBLW</p>
                    <p class="font-display text-3xl xl:text-4xl font-normal tracking-[-0.02em] leading-[1.15]">
                        {{ __('Indonesian spice freight, tracked from port to buyer') }}
                    </p>
                    <div class="flex flex-wrap items-center gap-5 pt-2 text-xs text-[#B5B0A6]">
                        <span class="inline-flex items-center gap-1.5">
                            <x-mode-icon mode="SEA" class="w-4 h-4 text-[#D4914A]" />
                            <span>{{ __('Sea Freight') }}</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <x-mode-icon mode="AIR" class="w-4 h-4 text-[#D4914A]" />
                            <span>{{ __('Air Freight') }}</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <x-mode-icon mode="ROAD" class="w-4 h-4 text-[#D4914A]" />
                            <span>{{ __('Road Freight') }}</span>
                        </span>
                    </div>
                </div>
            </aside>
        </div>
    @else
        @yield('content')
    @endif

    @stack('scripts')
</body>
</html>
