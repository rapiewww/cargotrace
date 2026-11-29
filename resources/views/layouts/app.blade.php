<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full scroll-smooth dark" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="map-tile-url" content="{{ config('cargotrace.map.tile_url') }}">
    <meta name="map-tile-attribution" content="{{ config('cargotrace.map.attribution') }}">

    <title>{{ $title ?? __('Nusa Freight: Multimodal Freight & Spice Tracking') }}</title>

    <!-- Instant Theme & Sidebar Rail Loader (Zero-Flicker, prefers-color-scheme fallback) -->
    <script>
        (function() {
            let savedTheme = localStorage.getItem('cargotrace_theme');
            if (!savedTheme) {
                savedTheme = (window.matchMedia && window.matchMedia('(prefers-color-scheme: light)').matches) ? 'light' : 'dark';
            }
            document.documentElement.setAttribute('data-theme', savedTheme);
            if (savedTheme === 'light') {
                document.documentElement.classList.add('light');
                document.documentElement.classList.remove('dark');
            } else {
                document.documentElement.classList.add('dark');
                document.documentElement.classList.remove('light');
            }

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
<body class="theme-page font-sans antialiased min-h-full flex flex-col selection:bg-cyan-500 selection:text-slate-950 transition-colors duration-200 relative">
    {{-- Faint Reusable SVG Network Motif (Fixed behind all application content, follows theme) --}}
    <div class="fixed inset-0 pointer-events-none z-0 overflow-hidden" aria-hidden="true">
        <x-svg-network-motif class="text-slate-500 dark:text-slate-300" />
    </div>

    <div class="min-h-full flex flex-col relative z-10">
        <!-- 1. RESPONSIVE ENTERPRISE MARITIME SIDEBAR (Fixed w-64 desktop, drawer mobile) -->
        @include('layouts.sidebar')

        <!-- 2. MAIN VIEW CONTAINER (Shifted right by w-64 or w-20 on desktop) -->
        <div id="main-content" class="lg:pl-64 pb-20 lg:pb-0 flex-1 flex flex-col min-h-screen theme-page transition-all duration-300">
            <!-- 3. TOP MINIMALIST HEADER BAR -->
            <header class="h-16 px-3 sm:px-8 flex items-center justify-between gap-2 border-b theme-border theme-header backdrop-blur-md sticky top-0 z-40 transition-colors duration-200">
                <!-- Top-Left: Unified Sidebar Toggle + Pill Theme Switch + Locale Switcher -->
                <div class="flex items-center space-x-1.5 sm:space-x-3 min-w-0">
                    <!-- Unified Sidebar Toggle Button (Desktop Rail Collapse / Mobile Drawer) -->
                    <button
                        type="button"
                        id="sidebar-toggle-btn"
                        onclick="window.CargoTrace && window.CargoTrace.toggleSidebar ? window.CargoTrace.toggleSidebar() : null"
                        class="inline-flex items-center justify-center w-11 h-11 rounded-xl theme-card-elevated border theme-border theme-text-secondary hover:text-blue-600 dark:hover:text-cyan-400 active:scale-95 transition cursor-pointer shrink-0"
                        aria-controls="main-sidebar"
                        aria-expanded="true"
                        aria-label="{{ __('Toggle navigation sidebar') }}"
                        title="{{ __('Toggle navigation sidebar') }}"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>

                    <button
                        type="button"
                        id="theme-toggle-btn"
                        role="switch"
                        aria-checked="true"
                        aria-pressed="true"
                        tabindex="0"
                        onclick="window.CargoTrace && window.CargoTrace.toggleTheme ? window.CargoTrace.toggleTheme() : null"
                        onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();window.CargoTrace&&window.CargoTrace.toggleTheme?window.CargoTrace.toggleTheme():null}"
                        class="relative flex items-center p-1 rounded-full bg-slate-200 dark:bg-slate-900 border border-slate-300 dark:border-slate-800 w-14 sm:w-16 h-8 transition-colors duration-200 focus:outline-none focus:ring-2 focus:ring-blue-500 cursor-pointer shrink-0"
                        aria-label="{{ __('Toggle dark and light theme') }}"
                        title="{{ __('Switch theme') }}"
                    >
                        <!-- Moon Icon (Left) -->
                        <span class="w-6 h-6 flex items-center justify-center text-slate-400 dark:text-cyan-400 transition-colors">
                            <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                <path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z"/>
                            </svg>
                        </span>
                        <!-- Sun Icon (Right) -->
                        <span class="w-6 h-6 flex items-center justify-center text-amber-500 dark:text-slate-500 transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                            </svg>
                        </span>
                    </button>

                    <!-- Language Switcher (EN | ID) -->
                    <x-locale-switcher size="md" />

                    <!-- Public Portal link -->
                    <a href="{{ route('welcome') }}" target="_blank" class="hidden md:inline-flex items-center text-xs theme-text-secondary hover:text-blue-600 dark:hover:text-cyan-400 transition-colors whitespace-nowrap">
                        <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                        {{ __('Public Portal') }}
                    </a>
                </div>

                <!-- Top-Right: New Shipment + User Pill + Notification Bell -->
                <div class="flex items-center space-x-2 sm:space-x-4 shrink-0">
                    @if(in_array(auth()->user()->role, ['admin', 'operator']))
                        <a href="{{ route('shipments.create') }}" class="hidden sm:inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-white font-semibold text-xs shadow-md shadow-blue-600/25 transition whitespace-nowrap">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 4v16m8-8H4"/></svg>
                            {{ __('New Shipment') }}
                        </a>
                    @endif

                    <!-- User Pill -->
                    <div class="flex items-center gap-2 p-1 sm:p-1.5 sm:pr-3 rounded-full theme-card-elevated border theme-border">
                        <div class="relative w-7 h-7 rounded-full bg-gradient-to-tr from-cyan-500 to-blue-600 flex items-center justify-center text-white text-[11px] font-bold shrink-0">
                            {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
                            <span class="absolute -bottom-0.5 -right-0.5 w-2 h-2 rounded-full bg-emerald-400 border border-white dark:border-slate-900"></span>
                        </div>
                        <span class="hidden sm:inline text-xs font-semibold theme-text-primary truncate max-w-[110px]">
                            {{ auth()->user()->name }}
                        </span>
                        <svg class="hidden sm:block w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </div>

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
                            class="relative p-2 rounded-full text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white bg-slate-100 dark:bg-slate-900/60 border border-slate-300 dark:border-slate-800 transition cursor-pointer"
                            aria-label="{{ __('View notifications') }}"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                            </svg>
                            @if($unreadCount > 0)
                                <span class="absolute top-1 right-1 w-2 h-2 rounded-full bg-cyan-400 animate-pulse"></span>
                            @endif
                        </button>

                        <div id="notif-menu" class="hidden absolute right-0 mt-3 w-80 sm:w-96 rounded-2xl theme-card-elevated border theme-border shadow-2xl p-4 z-50">
                            <div class="flex items-center justify-between pb-3 border-b theme-border">
                                <span class="text-xs font-semibold theme-heading">{{ __('Freight Alerts (:count)', ['count' => $unreadCount]) }}</span>
                                @if($unreadCount > 0)
                                    <form action="{{ route('notifications.read-all') }}" method="POST">
                                        @csrf
                                        <button type="submit" class="text-[11px] text-cyan-500 dark:text-cyan-400 hover:underline font-medium cursor-pointer">{{ __('Mark all read') }}</button>
                                    </form>
                                @endif
                            </div>
                            <div class="divide-y theme-border max-h-72 overflow-y-auto mt-2">
                                @forelse($unreadNotifications as $notif)
                                    <div class="py-2.5 space-y-1">
                                        <div class="flex items-center justify-between text-xs font-semibold theme-heading">
                                            <span>{{ $notif->title }}</span>
                                            <span class="text-[10px] theme-text-muted">{{ $notif->created_at->diffForHumans() }}</span>
                                        </div>
                                        <p class="text-xs theme-text-secondary leading-relaxed">{{ $notif->message }}</p>
                                    </div>
                                @empty
                                    <div class="py-6 text-center text-xs theme-text-muted">{{ __('No unread alerts') }}</div>
                                @endforelse
                            </div>
                            @if(Route::has('notifications.index'))
                                <div class="pt-3 border-t theme-border text-center">
                                    <a href="{{ route('notifications.index') }}" class="text-xs text-cyan-500 dark:text-cyan-400 hover:underline font-medium">{{ __('View all notifications') }} &rarr;</a>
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
                        <div class="p-3.5 rounded-2xl theme-card-elevated border border-emerald-500/40 bg-emerald-500/10 text-emerald-800 dark:text-emerald-200 text-xs flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0" aria-hidden="true"></span>
                                <span class="font-medium">{{ session('success') }}</span>
                            </div>
                            <button type="button" onclick="this.closest('#flash-success-banner').remove()" class="p-1.5 rounded-lg hover:bg-emerald-500/15 text-emerald-800 dark:text-emerald-200 transition cursor-pointer shrink-0" aria-label="{{ __('Dismiss notification') }}">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                    </div>
                @endif

                @if(session('error'))
                    <div id="flash-error-banner" role="alert" class="px-4 sm:px-6 lg:px-8 pt-5 max-w-[1720px] mx-auto">
                        <div class="p-3.5 rounded-2xl theme-card-elevated border border-rose-500/40 bg-rose-500/10 text-rose-800 dark:text-rose-200 text-xs flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="w-2 h-2 rounded-full bg-rose-500 shrink-0" aria-hidden="true"></span>
                                <span class="font-medium">{{ session('error') }}</span>
                            </div>
                            <button type="button" onclick="this.closest('#flash-error-banner').remove()" class="p-1.5 rounded-lg hover:bg-rose-500/15 text-rose-800 dark:text-rose-200 transition cursor-pointer shrink-0" aria-label="{{ __('Dismiss alert') }}">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                    </div>
                @endif

                @yield('content')
            </main>

            <!-- 5. FOOTER (Honest Maritime Attribution) -->
            <footer class="border-t theme-border py-6 text-xs theme-text-muted mt-auto theme-sidebar transition-colors duration-200">
                <div class="max-w-[1600px] mx-auto px-6 sm:px-8 flex flex-col sm:flex-row items-center justify-between gap-4">
                    <div class="flex items-center space-x-2">
                        <span class="font-bold theme-text-primary">{{ __('Nusa Freight • Multimodal Freight Visibility Platform') }}</span>
                        <span class="theme-text-muted">&bull;</span>
                        <span class="text-[11px] text-cyan-700 dark:text-cyan-400 font-mono">{{ __('Sea, Air & Road Tracking') }}</span>
                    </div>
                    <div class="flex items-center space-x-4 theme-text-muted text-[11px]">
                        <span>{{ __('Interactive 3D Earth Globe • Operator Checkpoints') }}</span>
                        <a href="{{ route('welcome') }}" class="hover:text-blue-600 dark:hover:text-cyan-400 transition">{{ __('Public Portal') }}</a>
                    </div>
                </div>
            </footer>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
