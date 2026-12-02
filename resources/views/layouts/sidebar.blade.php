@php
    $user = auth()->user();
    $role = $user->role ?? 'customer';
    $openExceptionsCount = in_array($role, ['admin', 'operator'])
        ? \App\Models\ShipmentException::where('status', 'OPEN')->count()
        : 0;
    $pendingQuotesCount = in_array($role, ['admin', 'operator'])
        ? \App\Models\FreightQuote::where('status', 'SUBMITTED')->count()
        : 0;
    $unpaidInvoicesCount = $role === 'customer' && $user
        ? \App\Models\Invoice::where('customer_id', $user->id)->where('status', 'ISSUED')->count()
        : 0;
    $unreadNotificationsCount = $user ? $user->notifications()->whereNull('read_at')->count() : 0;
@endphp

<!-- Mobile Drawer Backdrop -->
<div
    id="sidebar-backdrop"
    onclick="window.CargoTrace && window.CargoTrace.closeSidebar ? window.CargoTrace.closeSidebar() : null"
    class="fixed inset-0 bg-[#141413]/65 backdrop-blur-xs z-40 hidden lg:hidden transition-opacity"
    aria-hidden="true"
></div>

<!-- Global Responsive Deep Obsidian Sidebar (Collapsible Icon Rail on Desktop, Slide-out Drawer on Mobile) -->
<aside
    id="main-sidebar"
    class="fixed inset-y-0 left-0 z-50 w-64 bg-[#141413] text-[#F3F1EC] border-r border-[#F3F1EC]/10 flex flex-col justify-between py-5 px-4 transform -translate-x-full lg:translate-x-0 transition-all duration-300 ease-in-out"
    aria-label="{{ __('Main Navigation') }}"
>
    <!-- 1. Brand Logo (Isometric Container N) & Mobile Close -->
    <div class="space-y-5">
        <div class="sidebar-header flex items-center justify-between lg:justify-start pb-4 border-b border-[#F3F1EC]/10">
            <a href="{{ route('dashboard') }}" class="sidebar-brand-link flex items-center gap-3 group min-w-0" title="{{ __('Nusa Freight Operations') }}">
                <x-brand-logo size="md" variant="paper" />
                <div class="sidebar-full-only min-w-0">
                    <span class="font-display text-lg font-medium tracking-[-0.02em] text-[#F3F1EC] block leading-none truncate">
                        {{ config('app.name', 'Nusa Freight') }}
                    </span>
                    <span class="text-[11px] text-[#8E897F] block truncate mt-1">
                        {{ __('Freight Operations') }}
                    </span>
                </div>
            </a>

            <!-- Mobile Drawer Close Button -->
            <button
                type="button"
                onclick="window.CargoTrace && window.CargoTrace.closeSidebar ? window.CargoTrace.closeSidebar() : null"
                class="lg:hidden w-11 h-11 inline-flex items-center justify-center flex-shrink-0 rounded-lg text-[#B5B0A6] hover:text-[#F3F1EC] hover:bg-[#F3F1EC]/10 transition cursor-pointer"
                aria-label="{{ __('Close navigation') }}"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <!-- 2. Grouped Nav Links (Quiet Obsidian Chrome, Warm Spice Accent on Active) -->
        <nav class="space-y-5 overflow-y-auto max-h-[calc(100vh-220px)] pr-1 focus:outline-none">
            <!-- GROUP 1: OPERATIONS -->
            <div class="space-y-1">
                <span class="sidebar-full-only px-3 text-[11px] font-medium text-[#8E897F] block mb-1.5">
                    {{ __('Operations') }}
                </span>
                <div class="sidebar-collapsed-only hidden w-full h-[1px] bg-[#F3F1EC]/10 my-2"></div>

                <!-- Global View -->
                <a
                    href="{{ route('dashboard') }}"
                    title="{{ __('Global View') }}"
                    class="sidebar-link relative flex items-center gap-3 px-3 py-2 rounded-lg text-[13px] transition-colors {{ request()->routeIs('dashboard') ? 'bg-[#1C1B19] text-[#F3F1EC] font-medium border-l-2 border-[#D4914A]' : 'text-[#B5B0A6] hover:text-[#F3F1EC] hover:bg-[#F3F1EC]/5 font-normal' }}"
                >
                    <svg class="w-4 h-4 flex-shrink-0 {{ request()->routeIs('dashboard') ? 'text-[#D4914A]' : 'text-[#8E897F]' }}" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span class="sidebar-full-only">{{ __('Global View') }}</span>
                </a>

                <!-- Shipments -->
                <a
                    href="{{ route('shipments.index') }}"
                    title="{{ __('Shipments') }}"
                    class="sidebar-link relative flex items-center gap-3 px-3 py-2 rounded-lg text-[13px] transition-colors {{ request()->routeIs('shipments.*') ? 'bg-[#1C1B19] text-[#F3F1EC] font-medium border-l-2 border-[#D4914A]' : 'text-[#B5B0A6] hover:text-[#F3F1EC] hover:bg-[#F3F1EC]/5 font-normal' }}"
                >
                    <svg class="w-4 h-4 flex-shrink-0 {{ request()->routeIs('shipments.*') ? 'text-[#D4914A]' : 'text-[#8E897F]' }}" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                    </svg>
                    <span class="sidebar-full-only">{{ __('Shipments') }}</span>
                </a>

                <!-- Analytics -->
                <a
                    href="{{ route('analytics.index') }}"
                    title="{{ __('Analytics') }}"
                    class="sidebar-link relative flex items-center gap-3 px-3 py-2 rounded-lg text-[13px] transition-colors {{ request()->routeIs('analytics.*') ? 'bg-[#1C1B19] text-[#F3F1EC] font-medium border-l-2 border-[#D4914A]' : 'text-[#B5B0A6] hover:text-[#F3F1EC] hover:bg-[#F3F1EC]/5 font-normal' }}"
                >
                    <svg class="w-4 h-4 flex-shrink-0 {{ request()->routeIs('analytics.*') ? 'text-[#D4914A]' : 'text-[#8E897F]' }}" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                    </svg>
                    <span class="sidebar-full-only">{{ __('Analytics') }}</span>
                </a>

                <!-- Exceptions (Admin & Operator only) -->
                @if(in_array($role, ['admin', 'operator']))
                    <a
                        href="{{ route('operations.exceptions') }}"
                        title="{{ __('Exceptions') }}"
                        class="sidebar-link relative flex items-center justify-between px-3 py-2 rounded-lg text-[13px] transition-colors {{ request()->routeIs('operations.exceptions*') ? 'bg-[#261919] text-[#E6B8B8] font-medium border-l-2 border-[#C96565]' : 'text-[#B5B0A6] hover:text-[#F3F1EC] hover:bg-[#F3F1EC]/5 font-normal' }}"
                    >
                        <div class="flex items-center gap-3">
                            <svg class="w-4 h-4 flex-shrink-0 {{ request()->routeIs('operations.exceptions*') ? 'text-[#C96565]' : 'text-[#8E897F]' }}" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                            </svg>
                            <span class="sidebar-full-only">{{ __('Exceptions') }}</span>
                        </div>
                        @if($openExceptionsCount > 0)
                            <span class="sidebar-badge px-2 py-0.5 rounded-full text-[10px] font-mono font-medium bg-[#C96565]/20 text-[#E6B8B8] border border-[#C96565]/30">
                                {{ $openExceptionsCount }}
                            </span>
                        @endif
                    </a>
                @endif
            </div>

            <!-- GROUP 1B: COMMERCIAL & BILLING -->
            <div class="space-y-1">
                <span class="sidebar-full-only px-3 text-[11px] font-medium text-[#8E897F] block mb-1.5">
                    {{ __('Commercial') }}
                </span>
                <div class="sidebar-collapsed-only hidden w-full h-[1px] bg-[#F3F1EC]/10 my-2"></div>

                <!-- Freight Quotes -->
                <a
                    href="{{ route('quotes.index') }}"
                    title="{{ __('Freight Quotes') }}"
                    class="sidebar-link relative flex items-center justify-between px-3 py-2 rounded-lg text-[13px] transition-colors {{ request()->routeIs('quotes.*') ? 'bg-[#1C1B19] text-[#F3F1EC] font-medium border-l-2 border-[#D4914A]' : 'text-[#B5B0A6] hover:text-[#F3F1EC] hover:bg-[#F3F1EC]/5 font-normal' }}"
                >
                    <div class="flex items-center gap-3">
                        <svg class="w-4 h-4 flex-shrink-0 {{ request()->routeIs('quotes.*') ? 'text-[#D4914A]' : 'text-[#8E897F]' }}" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                        </svg>
                        <span class="sidebar-full-only">{{ __('Freight Quotes') }}</span>
                    </div>
                    @if($pendingQuotesCount > 0)
                        <span class="sidebar-badge px-2 py-0.5 rounded-full text-[10px] font-mono font-medium bg-[#D4914A]/20 text-[#F3F1EC] border border-[#D4914A]/35">
                            {{ $pendingQuotesCount }}
                        </span>
                    @endif
                </a>

                <!-- Invoices & Billing -->
                <a
                    href="{{ route('invoices.index') }}"
                    title="{{ __('Invoices & Billing') }}"
                    class="sidebar-link relative flex items-center justify-between px-3 py-2 rounded-lg text-[13px] transition-colors {{ request()->routeIs('invoices.*') || request()->routeIs('payments.*') ? 'bg-[#1C1B19] text-[#F3F1EC] font-medium border-l-2 border-[#D4914A]' : 'text-[#B5B0A6] hover:text-[#F3F1EC] hover:bg-[#F3F1EC]/5 font-normal' }}"
                >
                    <div class="flex items-center gap-3">
                        <svg class="w-4 h-4 flex-shrink-0 {{ request()->routeIs('invoices.*') || request()->routeIs('payments.*') ? 'text-[#D4914A]' : 'text-[#8E897F]' }}" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                        <span class="sidebar-full-only">{{ __('Invoices & Billing') }}</span>
                    </div>
                    @if($unpaidInvoicesCount > 0)
                        <span class="sidebar-badge px-2 py-0.5 rounded-full text-[10px] font-mono font-medium bg-[#D4914A]/20 text-[#F3F1EC] border border-[#D4914A]/35">
                            {{ $unpaidInvoicesCount }}
                        </span>
                    @endif
                </a>

                @if($role === 'customer')
                    <a
                        href="{{ route('account.trade-profile') }}"
                        title="{{ __('Trade Account') }}"
                        class="sidebar-link relative flex items-center gap-3 px-3 py-2 rounded-lg text-[13px] transition-colors {{ request()->routeIs('account.trade-profile*') ? 'bg-[#1C1B19] text-[#F3F1EC] font-medium border-l-2 border-[#D4914A]' : 'text-[#B5B0A6] hover:text-[#F3F1EC] hover:bg-[#F3F1EC]/5 font-normal' }}"
                    >
                        <svg class="w-4 h-4 flex-shrink-0 {{ request()->routeIs('account.trade-profile*') ? 'text-[#D4914A]' : 'text-[#8E897F]' }}" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                        <span class="sidebar-full-only">{{ __('Trade Account') }}</span>
                    </a>
                @endif
            </div>

            <!-- GROUP 2: INTELLIGENCE -->
            <div class="space-y-1">
                <span class="sidebar-full-only px-3 text-[11px] font-medium text-[#8E897F] block mb-1.5">
                    {{ __('Intelligence') }}
                </span>
                <div class="sidebar-collapsed-only hidden w-full h-[1px] bg-[#F3F1EC]/10 my-2"></div>

                <!-- Weather -->
                <a
                    href="{{ route('weather.index') }}"
                    title="{{ __('Location Weather') }}"
                    class="sidebar-link relative flex items-center gap-3 px-3 py-2 rounded-lg text-[13px] transition-colors {{ request()->routeIs('weather.*') ? 'bg-[#1C1B19] text-[#F3F1EC] font-medium border-l-2 border-[#D4914A]' : 'text-[#B5B0A6] hover:text-[#F3F1EC] hover:bg-[#F3F1EC]/5 font-normal' }}"
                >
                    <svg class="w-4 h-4 flex-shrink-0 {{ request()->routeIs('weather.*') ? 'text-[#D4914A]' : 'text-[#8E897F]' }}" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 00-9.78 2.096A4.001 4.001 0 003 15z"/>
                    </svg>
                    <span class="sidebar-full-only">{{ __('Location Weather') }}</span>
                </a>

                <!-- Currency -->
                <a
                    href="{{ route('currency.index') }}"
                    title="{{ __('Currency FX') }}"
                    class="sidebar-link relative flex items-center gap-3 px-3 py-2 rounded-lg text-[13px] transition-colors {{ request()->routeIs('currency.*') ? 'bg-[#1C1B19] text-[#F3F1EC] font-medium border-l-2 border-[#D4914A]' : 'text-[#B5B0A6] hover:text-[#F3F1EC] hover:bg-[#F3F1EC]/5 font-normal' }}"
                >
                    <svg class="w-4 h-4 flex-shrink-0 {{ request()->routeIs('currency.*') ? 'text-[#D4914A]' : 'text-[#8E897F]' }}" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                    </svg>
                    <span class="sidebar-full-only">{{ __('Currency FX') }}</span>
                </a>

                <!-- News -->
                <a
                    href="{{ route('news.index') }}"
                    title="{{ __('Freight News') }}"
                    class="sidebar-link relative flex items-center gap-3 px-3 py-2 rounded-lg text-[13px] transition-colors {{ request()->routeIs('news.*') ? 'bg-[#1C1B19] text-[#F3F1EC] font-medium border-l-2 border-[#D4914A]' : 'text-[#B5B0A6] hover:text-[#F3F1EC] hover:bg-[#F3F1EC]/5 font-normal' }}"
                >
                    <svg class="w-4 h-4 flex-shrink-0 {{ request()->routeIs('news.*') ? 'text-[#D4914A]' : 'text-[#8E897F]' }}" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/>
                    </svg>
                    <span class="sidebar-full-only">{{ __('Freight News') }}</span>
                </a>
            </div>

            <!-- GROUP 3: MASTER DATA (Admin & Operator only) -->
            @if(in_array($role, ['admin', 'operator']))
                <div class="space-y-1">
                    <span class="sidebar-full-only px-3 text-[11px] font-medium text-[#8E897F] block mb-1.5">
                        {{ __('Master Data') }}
                    </span>
                    <div class="sidebar-collapsed-only hidden w-full h-[1px] bg-[#F3F1EC]/10 my-2"></div>

                    <!-- Carriers -->
                    <a
                        href="{{ route('operations.carriers') }}"
                        title="{{ __('Carriers') }}"
                        class="sidebar-link relative flex items-center gap-3 px-3 py-2 rounded-lg text-[13px] transition-colors {{ request()->routeIs('operations.carriers*') ? 'bg-[#1C1B19] text-[#F3F1EC] font-medium border-l-2 border-[#D4914A]' : 'text-[#B5B0A6] hover:text-[#F3F1EC] hover:bg-[#F3F1EC]/5 font-normal' }}"
                    >
                        <svg class="w-4 h-4 flex-shrink-0 {{ request()->routeIs('operations.carriers*') ? 'text-[#D4914A]' : 'text-[#8E897F]' }}" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"/>
                        </svg>
                        <span class="sidebar-full-only">{{ __('Carriers') }}</span>
                    </a>

                    <!-- Locations -->
                    <a
                        href="{{ route('operations.locations') }}"
                        title="{{ __('Locations') }}"
                        class="sidebar-link relative flex items-center gap-3 px-3 py-2 rounded-lg text-[13px] transition-colors {{ request()->routeIs('operations.locations*') ? 'bg-[#1C1B19] text-[#F3F1EC] font-medium border-l-2 border-[#D4914A]' : 'text-[#B5B0A6] hover:text-[#F3F1EC] hover:bg-[#F3F1EC]/5 font-normal' }}"
                    >
                        <svg class="w-4 h-4 flex-shrink-0 {{ request()->routeIs('operations.locations*') ? 'text-[#D4914A]' : 'text-[#8E897F]' }}" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        <span class="sidebar-full-only">{{ __('Locations') }}</span>
                    </a>
                </div>
            @endif

            <!-- GROUP 4: ADMINISTRATION (Admin only) -->
            @if($role === 'admin')
                <div class="space-y-1">
                    <span class="sidebar-full-only px-3 text-[11px] font-medium text-[#8E897F] block mb-1.5">
                        {{ __('Administration') }}
                    </span>
                    <div class="sidebar-collapsed-only hidden w-full h-[1px] bg-[#F3F1EC]/10 my-2"></div>

                    <!-- Audit Logs -->
                    <a
                        href="{{ route('operations.audit-logs') }}"
                        title="{{ __('Audit Logs') }}"
                        class="sidebar-link relative flex items-center gap-3 px-3 py-2 rounded-lg text-[13px] transition-colors {{ request()->routeIs('operations.audit-logs*') ? 'bg-[#1C1B19] text-[#F3F1EC] font-medium border-l-2 border-[#D4914A]' : 'text-[#B5B0A6] hover:text-[#F3F1EC] hover:bg-[#F3F1EC]/5 font-normal' }}"
                    >
                        <svg class="w-4 h-4 flex-shrink-0 {{ request()->routeIs('operations.audit-logs*') ? 'text-[#D4914A]' : 'text-[#8E897F]' }}" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        <span class="sidebar-full-only">{{ __('Audit Logs') }}</span>
                    </a>

                    <!-- Users -->
                    @if(Route::has('admin.users.index'))
                        <a
                            href="{{ route('admin.users.index') }}"
                            title="{{ __('Users') }}"
                            class="sidebar-link relative flex items-center gap-3 px-3 py-2 rounded-lg text-[13px] transition-colors {{ request()->routeIs('admin.users.*') ? 'bg-[#1C1B19] text-[#F3F1EC] font-medium border-l-2 border-[#D4914A]' : 'text-[#B5B0A6] hover:text-[#F3F1EC] hover:bg-[#F3F1EC]/5 font-normal' }}"
                        >
                            <svg class="w-4 h-4 flex-shrink-0 {{ request()->routeIs('admin.users.*') ? 'text-[#D4914A]' : 'text-[#8E897F]' }}" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                            </svg>
                            <span class="sidebar-full-only">{{ __('Users') }}</span>
                        </a>
                    @endif

                    <!-- Delay Thresholds -->
                    @if(Route::has('admin.settings'))
                        <a
                            href="{{ route('admin.settings') }}"
                            title="{{ __('Delay Thresholds') }}"
                            class="sidebar-link relative flex items-center gap-3 px-3 py-2 rounded-lg text-[13px] transition-colors {{ request()->routeIs('admin.settings*') ? 'bg-[#1C1B19] text-[#F3F1EC] font-medium border-l-2 border-[#D4914A]' : 'text-[#B5B0A6] hover:text-[#F3F1EC] hover:bg-[#F3F1EC]/5 font-normal' }}"
                        >
                            <svg class="w-4 h-4 flex-shrink-0 {{ request()->routeIs('admin.settings*') ? 'text-[#D4914A]' : 'text-[#8E897F]' }}" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span class="sidebar-full-only">{{ __('Delay Thresholds') }}</span>
                        </a>
                    @endif
                </div>
            @endif
        </nav>
    </div>

    <!-- 3. Footer: User Status & Sign Out -->
    <div class="pt-3 border-t border-[#F3F1EC]/10 space-y-2">
        <div class="sidebar-footer-card p-2.5 rounded-lg bg-[#1C1B19] border border-[#F3F1EC]/10 flex items-center justify-between gap-2">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="relative w-8 h-8 rounded-md bg-[#2A2825] flex items-center justify-center text-[#F3F1EC] font-mono text-xs font-medium flex-shrink-0">
                    {{ strtoupper(substr($user->name ?? 'User', 0, 2)) }}
                    @if($unreadNotificationsCount > 0)
                        <span class="absolute -top-1 -right-1 w-2 h-2 rounded-full bg-[#D4914A] border border-[#141413]"></span>
                    @endif
                </div>
                <div class="sidebar-full-only min-w-0 flex-1">
                    <span class="text-xs font-medium text-[#F3F1EC] block truncate">
                        {{ $user->name ?? 'User' }}
                    </span>
                    <span class="text-[11px] text-[#D4914A] block truncate">
                        {{ __(ucfirst($role)) }}
                    </span>
                </div>
            </div>

            <!-- Sign Out Icon Button -->
            <form action="{{ route('logout') }}" method="POST" class="inline flex-shrink-0">
                @csrf
                <button
                    type="submit"
                    class="p-1.5 rounded-lg text-[#8E897F] hover:text-[#FCA5A5] hover:bg-[#F43F5E]/10 transition cursor-pointer"
                    title="{{ __('Sign Out') }}"
                    aria-label="{{ __('Sign Out') }}"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                    </svg>
                </button>
            </form>
        </div>
    </div>
</aside>
