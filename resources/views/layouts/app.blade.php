<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full scroll-smooth light" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="map-tile-url" content="{{ config('cargotrace.map.tile_url') }}">
    <meta name="map-tile-attribution" content="{{ config('cargotrace.map.attribution') }}">

    <title>{{ $title ?? __('Nusa Freight: Multimodal Freight & Cargo Tracking') }}</title>

    <!-- Editorial Typography: Fraunces (Display), Inter (Interface), JetBrains Mono (Codes) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,400..500;1,9..144,400&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">

    <!-- Curated Theme Lock & Sidebar Rail Loader -->
    <script>
        (function() {
            document.documentElement.setAttribute('data-theme', 'light');
            document.documentElement.classList.add('light');
            document.documentElement.classList.remove('dark');
            localStorage.setItem('cargotrace_theme', 'light');

            const savedSidebar = localStorage.getItem('cargotrace_sidebar_collapsed');
            if (savedSidebar === 'true') {
                document.documentElement.classList.add('sidebar-is-collapsed');
            }
        })();
    </script>

    <!-- Scripts & Styles via Vite -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @stack('styles')
</head>
<body class="bg-[#F3F1EC] text-[#141413] font-sans antialiased min-h-full flex flex-col selection:bg-[#9A4E1C] selection:text-[#F3F1EC] relative">
    {{-- Faint Reusable SVG Network Motif (Subtle behind Warm Stone workspace) --}}
    <div class="fixed inset-0 pointer-events-none z-0 overflow-hidden" aria-hidden="true">
        <x-svg-network-motif class="text-[#141413]" />
    </div>

    <div class="min-h-full flex flex-col relative z-10">
        <!-- 1. DEEP OBSIDIAN SIDEBAR (Fixed w-64 desktop, collapsible icon rail, drawer mobile) -->
        @include('layouts.sidebar')

        <!-- 2. WARM STONE WORKSPACE CONTAINER -->
        <div id="main-content" class="lg:pl-64 pb-20 lg:pb-0 flex-1 flex flex-col min-h-screen bg-[#F3F1EC] transition-all duration-300">
            <!-- 3. EDITORIAL TOPBAR (No Theme Toggle) -->
            <header class="h-16 px-4 sm:px-8 flex items-center justify-between gap-3 border-b border-[#141413]/10 bg-[#F3F1EC]/95 backdrop-blur-sm sticky top-0 z-40">
                <!-- Top-Left: Unified Sidebar Toggle + Locale Switcher + Public Portal Link -->
                <div class="flex items-center gap-2.5 sm:gap-3.5 min-w-0">
                    <button
                        type="button"
                        id="sidebar-toggle-btn"
                        onclick="window.CargoTrace && window.CargoTrace.toggleSidebar ? window.CargoTrace.toggleSidebar() : null"
                        class="inline-flex items-center justify-center w-10 h-10 rounded-lg theme-card-elevated border border-[#141413]/12 text-[#4A4843] hover:text-[#141413] hover:border-[#141413]/25 active:scale-95 transition-colors cursor-pointer shrink-0"
                        aria-controls="main-sidebar"
                        aria-expanded="true"
                        aria-label="{{ __('Toggle navigation sidebar') }}"
                        title="{{ __('Toggle navigation sidebar') }}"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>

                    <!-- Language Switcher (EN | ID) -->
                    <x-locale-switcher size="sm" />

                    <!-- Public Portal link -->
                    <a href="{{ route('welcome') }}" target="_blank" class="hidden md:inline-flex items-center gap-1.5 text-xs font-medium text-[#4A4843] hover:text-[#9A4E1C] transition-colors whitespace-nowrap">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                        <span>{{ __('Public Portal') }}</span>
                    </a>
                </div>

                <!-- Top-Right: New Shipment + User Pill + Notification Bell -->
                <div class="flex items-center gap-2.5 sm:gap-3 shrink-0">
                    @if(in_array(auth()->user()->role, ['admin', 'operator']))
                        <a href="{{ route('shipments.create') }}" class="hidden sm:inline-flex items-center gap-1.5 min-h-[38px] px-4 py-2 rounded-full bg-[#141413] hover:bg-[#9A4E1C] text-[#F3F1EC] font-medium text-xs transition-colors whitespace-nowrap">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                            <span>{{ __('New Shipment') }}</span>
                        </a>
                    @else
                        <a href="{{ route('quotes.create') }}" class="hidden sm:inline-flex items-center gap-1.5 min-h-[38px] px-4 py-2 rounded-full bg-[#141413] hover:bg-[#9A4E1C] text-[#F3F1EC] font-medium text-xs transition-colors whitespace-nowrap">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                            <span>{{ __('Request Quote') }}</span>
                        </a>
                    @endif

                    <!-- User Pill -->
                    <a href="{{ route('account.trade-profile') }}" class="flex items-center gap-2 p-1 sm:pr-3 rounded-full bg-white border border-[#141413]/12 hover:border-[#9A4E1C]/40 transition-colors" title="{{ __('Trade Account Profile') }}">
                        <div class="relative w-7 h-7 rounded-full bg-[#EAE6DD] flex items-center justify-center text-[#141413] font-mono text-[11px] font-medium shrink-0">
                            {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
                            <span class="absolute -bottom-0.5 -right-0.5 w-2 h-2 rounded-full {{ auth()->user()->isVerifiedTradeAccount() ? 'bg-[#3D6B52]' : 'bg-[#B06A2B]' }} border border-white"></span>
                        </div>
                        <span class="hidden sm:inline text-xs font-medium text-[#141413] truncate max-w-[120px]">
                            {{ auth()->user()->name }}
                        </span>
                    </a>

                    <!-- In-App Notifications Dropdown Button -->
                    @php
                        $unreadNotifications = auth()->user()->notifications()->whereNull('read_at')->latest()->take(5)->get();
                        $unreadCount = auth()->user()->notifications()->whereNull('read_at')->count();
                    @endphp
                    <div class="relative">
                        <button
                            id="notif-btn"
                            type="button"
                            onclick="document.getElementById('notif-menu').classList.toggle('hidden')"
                            class="relative w-9 h-9 rounded-full bg-white border border-[#141413]/12 text-[#4A4843] hover:text-[#141413] hover:border-[#141413]/25 flex items-center justify-center transition-colors cursor-pointer"
                            aria-label="{{ __('View notifications') }}"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                            </svg>
                            @if($unreadCount > 0)
                                <span class="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-[#9A4E1C]"></span>
                            @endif
                        </button>

                        <div id="notif-menu" class="hidden absolute right-0 mt-2.5 w-80 sm:w-96 rounded-xl bg-white border border-[#141413]/12 shadow-lg p-4 z-50">
                            <div class="flex items-center justify-between pb-3 border-b border-[#141413]/10">
                                <span class="text-xs font-medium text-[#141413]">{{ __('Freight Alerts (:count)', ['count' => $unreadCount]) }}</span>
                                @if($unreadCount > 0)
                                    <form action="{{ route('notifications.read-all') }}" method="POST">
                                        @csrf
                                        <button type="submit" class="text-[11px] text-[#9A4E1C] hover:underline font-medium cursor-pointer">{{ __('Mark all read') }}</button>
                                    </form>
                                @endif
                            </div>
                            <div class="divide-y divide-[#141413]/10 max-h-72 overflow-y-auto mt-2">
                                @forelse($unreadNotifications as $notif)
                                    <div class="py-2.5 space-y-1">
                                        <div class="flex items-center justify-between text-xs font-medium text-[#141413]">
                                            <span>{{ $notif->title }}</span>
                                            <span class="text-[10px] font-mono text-[#6B6760]">{{ $notif->created_at->diffForHumans() }}</span>
                                        </div>
                                        <p class="text-xs text-[#4A4843] leading-relaxed">{{ $notif->message }}</p>
                                    </div>
                                @empty
                                    <div class="py-6 text-center text-xs text-[#6B6760]">{{ __('No unread alerts') }}</div>
                                @endforelse
                            </div>
                            @if(Route::has('notifications.index'))
                                <div class="pt-3 border-t border-[#141413]/10 text-center">
                                    <a href="{{ route('notifications.index') }}" class="text-xs text-[#9A4E1C] hover:underline font-medium">{{ __('View all notifications') }} &rarr;</a>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </header>

            <!-- 4. PAGE CONTENT -->
            <main class="flex-1">
                @if(session('success'))
                    <div id="flash-success-banner" role="status" class="px-4 sm:px-6 lg:px-8 pt-5 max-w-[1720px] mx-auto">
                        <div class="p-3.5 rounded-xl bg-white border border-[#3D6B52]/30 text-[#141413] text-xs flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="w-2 h-2 rounded-full bg-[#3D6B52] shrink-0" aria-hidden="true"></span>
                                <span class="font-medium">{{ session('success') }}</span>
                            </div>
                            <button type="button" onclick="this.closest('#flash-success-banner').remove()" class="p-1.5 rounded-lg hover:bg-[#FAF8F4] text-[#4A4843] transition cursor-pointer shrink-0" aria-label="{{ __('Dismiss notification') }}">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                    </div>
                @endif

                @if(session('error'))
                    <div id="flash-error-banner" role="alert" class="px-4 sm:px-6 lg:px-8 pt-5 max-w-[1720px] mx-auto">
                        <div class="p-3.5 rounded-xl bg-[#FAF0F0] border border-[#9E3B3B]/25 text-[#9E3B3B] text-xs flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="w-2 h-2 rounded-full bg-[#9E3B3B] shrink-0" aria-hidden="true"></span>
                                <span class="font-medium">{{ session('error') }}</span>
                            </div>
                            <button type="button" onclick="this.closest('#flash-error-banner').remove()" class="p-1.5 rounded-lg hover:bg-[#F3E2E2] text-[#9E3B3B] transition cursor-pointer shrink-0" aria-label="{{ __('Dismiss alert') }}">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                    </div>
                @endif

                @yield('content')
            </main>

            <!-- 5. EDITORIAL WORKSPACE FOOTER -->
            <footer class="border-t border-[#141413]/10 py-5 text-xs text-[#6B6760] mt-auto bg-[#F3F1EC]">
                <div class="max-w-[1720px] mx-auto px-4 sm:px-8 flex flex-col sm:flex-row items-center justify-between gap-3">
                    <div class="flex items-center gap-2 flex-wrap justify-center sm:justify-start">
                        <span class="font-medium text-[#141413]">{{ __('Nusa Freight • Multimodal Freight Visibility Platform') }}</span>
                        <span class="text-[#141413]/25" aria-hidden="true">&bull;</span>
                        <span class="text-[11px] text-[#9A4E1C] font-mono">{{ __('Sea, Air & Road Tracking') }}</span>
                    </div>
                    <div class="flex items-center gap-4 text-[11px] text-[#6B6760]">
                        <span>{{ __('Interactive 3D Earth Globe • Operator Checkpoints') }}</span>
                        <a href="{{ route('welcome') }}" class="hover:text-[#9A4E1C] transition-colors">{{ __('Public Portal') }}</a>
                    </div>
                </div>
            </footer>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
