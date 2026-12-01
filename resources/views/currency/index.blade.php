@extends('layouts.app')

@section('content')
<div class="p-6 sm:p-8 space-y-8 max-w-[1600px] mx-auto">
    <!-- Header with Source Status & Provider Attribution -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-6 border-b theme-border">
        <div>
            <div class="flex flex-wrap items-center gap-2.5">
                <span class="text-xs font-mono font-medium text-[#9A4E1C] px-2.5 py-0.5 rounded-full bg-[#EAE6DD]/80 border border-[#9A4E1C]/20">
                    {{ __('Daily reference rates') }}
                </span>
                <x-data-source-badge :source="$dataSource" />
                @if($timeLastUpdateUtc)
                    <span class="text-xs theme-text-muted font-mono">
                        {{ __('Updated :time', ['time' => $timeLastUpdateUtc]) }}
                    </span>
                @endif
                <a
                    href="{{ $providerUrl }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="text-xs theme-text-muted hover:text-[#9A4E1C] transition-colors underline underline-offset-2 inline-flex items-center gap-1 font-sans"
                >
                    <span>{{ $attributionText }}</span>
                    <svg class="w-3 h-3 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                </a>
            </div>
            <h1 class="font-display text-2xl sm:text-3xl font-normal theme-heading tracking-[-0.02em] mt-2">
                {{ __('Currency Converter & Reference Rates') }}
            </h1>
            <p class="text-xs sm:text-sm theme-text-secondary mt-1">
                {{ __('Global currency valuations for sea, air, and road consignments, manifest reconciliation, and portfolio valuation.') }}
            </p>
        </div>

        <!-- Base Matrix Quick Switcher -->
        <div class="flex items-center gap-2">
            <span class="text-xs theme-text-secondary font-medium">{{ __('Base matrix:') }}</span>
            <div class="flex items-center gap-1.5">
                @foreach(['USD', 'EUR', 'INR', 'IDR'] as $b)
                    <a
                        href="?base={{ $b }}@if(request('matrix'))&matrix={{ request('matrix') }}@endif"
                        class="px-2.5 py-1 rounded-lg text-xs font-mono font-medium transition-colors border {{ $baseCurrency === $b ? 'bg-[#141413] text-[#F3F1EC] border-[#141413]' : 'theme-card-elevated theme-border theme-text-secondary hover:theme-heading hover:border-[#141413]/30' }}"
                    >
                        {{ $b }}
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    @if($error)
        <!-- Failure State Error Banner -->
        <div class="p-6 rounded-xl bg-[#FBF4EC] border border-[#B06A2B]/30 text-[#141413] space-y-3">
            <div class="flex items-center gap-3">
                <svg class="w-6 h-6 text-[#9A4E1C] flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <div>
                    <h3 class="text-sm font-medium text-[#9A4E1C]">{{ __('Exchange Rate Service Notice') }}</h3>
                    <p class="text-xs theme-text-secondary mt-0.5">{{ $error }}</p>
                </div>
            </div>
            <div class="pt-1">
                <button
                    type="button"
                    onclick="window.location.reload()"
                    class="px-4 py-2 rounded-lg bg-[#141413] hover:bg-[#9A4E1C] text-[#F3F1EC] text-xs font-medium transition-colors cursor-pointer"
                >
                    {{ __('Retry Connection') }}
                </button>
            </div>
        </div>
    @endif

    <!-- Top Section: Interactive Multi-Currency Converter & Portfolio Breakdown -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- Left: Interactive Searchable Converter & 30-Day History Chart (7 cols) -->
        <div class="lg:col-span-7 p-6 sm:p-8 rounded-xl theme-card border theme-border space-y-6 transition-colors duration-200">
            <div class="flex items-center justify-between pb-3 border-b theme-border">
                <div class="space-y-0.5">
                    <h2 class="font-display text-lg font-normal theme-heading">{{ __('Currency converter') }}</h2>
                    <span class="text-xs theme-text-secondary block">{{ __('Convert consignments across world currencies with daily reference rates') }}</span>
                </div>
                <span class="text-xs text-[#9A4E1C] font-mono">{{ __('Daily reference rates') }}</span>
            </div>

            <!-- Inputs & Swap Button with Searchable Comboboxes -->
            <div class="space-y-3">
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                    <!-- Amount Input (4 cols) -->
                    <div class="sm:col-span-4 space-y-1">
                        <label for="calc-amount" class="text-xs font-medium theme-text-secondary block">{{ __('Amount') }}</label>
                        <input
                            type="number"
                            id="calc-amount"
                            value="2850"
                            min="0"
                            step="any"
                            oninput="runFullCurrencyCalculation()"
                            class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border text-sm font-mono font-medium tabular-nums focus:outline-none focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30"
                        >
                    </div>

                    <!-- From Combobox (3 cols) -->
                    <div class="sm:col-span-3 space-y-1 relative">
                        <label for="from-search" class="text-xs font-medium theme-text-secondary block">{{ __('From') }}</label>
                        <div class="relative">
                            <input
                                type="text"
                                id="from-search"
                                value="USD"
                                autocomplete="off"
                                role="combobox"
                                aria-expanded="false"
                                aria-autocomplete="list"
                                aria-controls="from-dropdown"
                                class="w-full px-3 py-2.5 rounded-lg theme-input border theme-border text-xs font-mono font-medium focus:outline-none focus:border-[#9A4E1C] cursor-pointer uppercase"
                                onclick="toggleCombobox('from')"
                                oninput="filterCombobox('from')"
                            >
                            <div id="from-dropdown" role="listbox" class="absolute z-50 left-0 right-0 top-full mt-1 max-h-60 overflow-y-auto rounded-xl theme-card-elevated border theme-border shadow-[0_14px_32px_-8px_rgba(20,20,19,0.22)] hidden">
                                <!-- Populated dynamically via JS -->
                            </div>
                        </div>
                    </div>

                    <!-- Swap Button (1 col) -->
                    <div class="sm:col-span-1 flex items-center justify-center pb-0.5">
                        <button
                            type="button"
                            onclick="swapFullCurrencies()"
                            class="w-10 h-10 rounded-lg theme-card-elevated hover:bg-[#141413] theme-heading hover:text-[#F3F1EC] border theme-border transition-colors flex items-center justify-center text-base cursor-pointer"
                            title="{{ __('Swap Currencies') }}"
                            aria-label="{{ __('Swap Currencies') }}"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                        </button>
                    </div>

                    <!-- To Combobox (4 cols) -->
                    <div class="sm:col-span-4 space-y-1 relative">
                        <label for="to-search" class="text-xs font-medium theme-text-secondary block">{{ __('To') }}</label>
                        <div class="relative">
                            <input
                                type="text"
                                id="to-search"
                                value="IDR"
                                autocomplete="off"
                                role="combobox"
                                aria-expanded="false"
                                aria-autocomplete="list"
                                aria-controls="to-dropdown"
                                class="w-full px-3 py-2.5 rounded-lg theme-input border theme-border text-xs font-mono font-medium focus:outline-none focus:border-[#9A4E1C] cursor-pointer uppercase"
                                onclick="toggleCombobox('to')"
                                oninput="filterCombobox('to')"
                            >
                            <div id="to-dropdown" role="listbox" class="absolute z-50 left-0 right-0 top-full mt-1 max-h-60 overflow-y-auto rounded-xl theme-card-elevated border theme-border shadow-[0_14px_32px_-8px_rgba(20,20,19,0.22)] hidden">
                                <!-- Populated dynamically via JS -->
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Pairs List (localStorage) -->
                <div id="recent-pairs-container"></div>
            </div>

            <!-- Converted Big Display Output -->
            <div class="p-6 rounded-xl theme-card-elevated border theme-border flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                <div class="space-y-1">
                    <span class="text-xs theme-text-secondary">{{ __('Converted Consignment Valuation:') }}</span>
                    <span id="full-calc-details" class="text-xs font-mono font-medium theme-heading block">
                        1 USD = 15,873.00 IDR
                    </span>
                    <span class="text-[11px] theme-text-muted font-mono block">
                        {{ __('Net equivalent valuation at latest reference rates') }}
                    </span>
                </div>
                <div class="text-left sm:text-right">
                    <span id="full-calc-result" class="font-display text-2xl sm:text-3xl font-normal text-[#9A4E1C] tabular-nums block">
                        Rp 45,238,050
                    </span>
                    <span id="full-calc-currency-name" class="text-[11px] theme-text-muted font-sans font-medium block">
                        Indonesian Rupiah
                    </span>
                </div>
            </div>

            <!-- 30-Day Historical Rate Trend (Frankfurter API via Chart.js) -->
            <div id="history-chart-card" class="space-y-3 pt-2">
                <div class="flex items-center justify-between pb-2 border-b theme-border">
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-medium theme-heading">{{ __('30-Day reference rate trend') }}</span>
                        <span class="text-xs text-[#9A4E1C] font-mono">{{ __('ECB via Frankfurter') }}</span>
                    </div>
                    <span id="history-pair-label" class="text-xs font-mono theme-text-muted">USD / EUR</span>
                </div>
                <div class="relative h-48 w-full">
                    <canvas id="currencyHistoryChart"></canvas>
                </div>
            </div>

            <div id="history-unavailable-notice" class="hidden p-3 rounded-lg theme-card-elevated border theme-border text-xs theme-text-secondary text-center">
                {{ __('Historical 30-day ECB chart is available for reference currency pairs (USD, EUR, INR, IDR, SGD, GBP, JPY, etc.).') }}
            </div>
        </div>

        <!-- Right: Authentic Portfolio Value by Currency (5 cols) -->
        <div class="lg:col-span-5 p-6 sm:p-8 rounded-xl theme-card border theme-border space-y-6 transition-colors duration-200">
            <div class="space-y-1 pb-3 border-b theme-border">
                <div class="flex items-center justify-between">
                    <h2 class="font-display text-lg font-normal theme-heading">{{ __('Portfolio value by currency') }}</h2>
                    <span class="text-xs font-mono text-[#9A4E1C]">
                        {{ auth()->user()->role === 'customer' ? __('My Shipments') : __('Global Consignments') }}
                    </span>
                </div>
                <p class="text-xs theme-text-secondary">
                    {{ __('Aggregated declared manifest valuation of your consignments grouped by original sovereign currency.') }}
                </p>
            </div>

            <!-- Portfolio Summary KPI -->
            <div class="p-4 rounded-xl theme-card-elevated border theme-border flex items-center justify-between">
                <div>
                    <span class="text-xs theme-text-secondary font-medium block">{{ __('Total converted value') }}</span>
                    <span class="font-display text-2xl sm:text-3xl font-normal theme-heading tabular-nums">
                        ${{ number_format($totalPortfolioUsd, 2) }} <span class="text-xs theme-text-muted font-sans">USD</span>
                    </span>
                </div>
                <div class="text-right">
                    <span class="text-xs theme-text-secondary font-medium block">{{ __('Consignments') }}</span>
                    <span class="font-display text-xl font-normal theme-heading tabular-nums">
                        {{ $totalShipmentsCount }}
                    </span>
                </div>
            </div>

            <!-- Currency Breakdown List -->
            @if($portfolioByCurrency->isEmpty())
                <div class="p-8 text-center rounded-xl theme-card-elevated border theme-border space-y-2">
                    <span class="text-xs theme-text-secondary block">{{ __('No consignments on record in your portfolio.') }}</span>
                    @if(in_array(auth()->user()->role, ['admin', 'operator']))
                        <a href="{{ route('shipments.create') }}" class="inline-block mt-2 px-4 py-2 rounded-full bg-[#141413] hover:bg-[#9A4E1C] text-[#F3F1EC] text-xs font-medium transition-colors">
                            {{ __('Create First Consignment') }} &rarr;
                        </a>
                    @endif
                </div>
            @else
                <div class="space-y-3 max-h-80 overflow-y-auto pr-1">
                    @foreach($portfolioByCurrency as $row)
                        @php
                            $sharePct = $totalPortfolioUsd > 0 ? round(($row->total_usd / $totalPortfolioUsd) * 100, 1) : 0;
                        @endphp
                        <div class="p-3.5 rounded-xl theme-card-elevated border theme-border space-y-2">
                            <div class="flex items-center justify-between text-xs font-mono">
                                <div class="flex items-center gap-2.5">
                                    <span class="w-8 h-7 rounded-md bg-[#EAE6DD] text-[#9A4E1C] border border-[#9A4E1C]/20 flex items-center justify-center font-medium text-[11px]">
                                        {{ $row->currency_code }}
                                    </span>
                                    <div>
                                        <span class="font-medium theme-heading block">{{ $row->currency_code }}</span>
                                        <span class="text-[10px] font-sans theme-text-muted">{{ $row->shipments_count === 1 ? __(':count shipment', ['count' => $row->shipments_count]) : __(':count shipments', ['count' => $row->shipments_count]) }}</span>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <span class="font-medium theme-heading block tabular-nums">
                                        {{ number_format($row->total_declared, 2) }} {{ $row->currency_code }}
                                    </span>
                                    <span class="text-[10px] text-[#9A4E1C] block tabular-nums">
                                        ${{ number_format($row->total_usd, 2) }} USD ({{ $sharePct }}%)
                                    </span>
                                </div>
                            </div>

                            <!-- Share Progress Bar -->
                            <div class="w-full h-1.5 rounded-full bg-[#EAE6DD] overflow-hidden">
                                <div class="h-full rounded-full bg-[#9A4E1C] transition-all duration-500" style="width: {{ $sharePct }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="p-3 rounded-lg theme-card-elevated border theme-border text-[11px] theme-text-secondary">
                <span>{{ __('All values converted at current official exchange reference rates with database audit integrity.') }}</span>
            </div>
        </div>

    </div>

    <!-- Bottom Section: Cross-Rate Matrix with User Currencies Selection -->
    <div class="p-6 sm:p-8 rounded-xl theme-card border theme-border space-y-5 transition-colors duration-200">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-3 border-b theme-border">
            <div>
                <h3 class="font-display text-lg font-normal theme-heading">{{ __('Freight cross-rate matrix') }}</h3>
                <span class="text-xs theme-text-secondary">{{ __('Select 3 to 8 currencies to configure the multi-currency conversion grid') }}</span>
            </div>
            <div class="flex items-center gap-2">
                <span class="text-xs font-mono text-[#9A4E1C] font-medium">
                    {{ __('Matrix base: :currency', ['currency' => $baseCurrency]) }}
                </span>
            </div>
        </div>

        <!-- Matrix Currency Selector Pills (Pick 3 - 8) -->
        <div class="space-y-2">
            <span class="text-xs theme-text-secondary block font-medium">
                {{ __('Included matrix currencies (pick 3 to 8):') }}
            </span>
            <div class="flex flex-wrap items-center gap-2">
                @php
                    $availablePills = array_unique(array_merge($pinnedCurrencies, $matrixCurrencies));
                @endphp
                @foreach($availablePills as $cur)
                    @php
                        $isSelected = in_array($cur, $matrixCurrencies, true);
                    @endphp
                    <button
                        type="button"
                        onclick="toggleMatrixCurrency('{{ $cur }}')"
                        class="px-3 py-1 rounded-full text-xs font-mono font-medium transition-colors border cursor-pointer {{ $isSelected ? 'bg-[#141413] text-[#F3F1EC] border-[#141413]' : 'theme-card-elevated theme-border theme-text-secondary hover:theme-heading hover:border-[#141413]/30' }}"
                    >
                        {{ $cur }} {{ $isSelected ? '✓' : '+' }}
                    </button>
                @endforeach
            </div>
        </div>

        <!-- Cross-Rate Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left border-collapse">
                <thead>
                    <tr class="border-b theme-border text-[10px] font-mono uppercase tracking-wider theme-text-secondary">
                        <th class="py-2.5 px-3">{{ __('Currency') }}</th>
                        @foreach($matrixCurrencies as $col)
                            <th class="py-2.5 px-3 text-right">{{ __('Per 1 :code', ['code' => $col]) }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y theme-border font-mono tabular-nums">
                    @foreach($matrixCurrencies as $row)
                        <tr class="hover:bg-[#FAF8F4] transition-colors">
                            <td class="py-3 px-3 font-medium theme-heading">
                                1 {{ $row }}
                            </td>
                            @foreach($matrixCurrencies as $col)
                                <td class="py-3 px-3 text-right tabular-nums {{ $row === $col ? 'theme-text-muted font-normal bg-[#FAF8F4]' : 'font-medium text-[#141413]' }}">
                                    {{ in_array($col, ['IDR', 'JPY', 'KRW', 'VND'], true) ? number_format($crossMatrix[$row][$col] ?? 1, 0) : number_format($crossMatrix[$row][$col] ?? 1, 4) }}
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Vanilla JS Multi-Currency Combobox & Interactive Chart --}}
<script>
    const allCurrencyCodes = @json($allCurrencies);
    const pinnedCurrencies = @json($pinnedCurrencies);
    const globalRates = @json($rates);
    const frankfurterCurrencies = @json($frankfurterCurrencies);
    let activeMatrixCurrencies = @json($matrixCurrencies);

    @php
        $fxI18n = [
            'popular' => __('Popular'),
            'allCurrencies' => __('All currencies'),
            'noMatchingCurrency' => __('No matching currency'),
            'recentPairs' => __('Recent pairs:'),
            'minCurrenciesAlert' => __('A minimum of 3 currencies is required for the cross-rate matrix.'),
            'maxCurrenciesAlert' => __('A maximum of 8 currencies can be selected in the matrix.'),
            'rateLabel' => __('Rate'),
        ];
    @endphp
    const fxI18n = @json($fxI18n);

    let displayNames;
    try {
        displayNames = new Intl.DisplayNames([@json(app()->getLocale())], { type: 'currency' });
    } catch (e) {
        displayNames = { of: (c) => c };
    }

    function getCurrencyFullName(code) {
        try {
            return displayNames.of(code) || code;
        } catch (e) {
            return code;
        }
    }

    function renderDropdownOptions(type, filterText = '') {
        const dropdown = document.getElementById(type + '-dropdown');
        if (!dropdown) return;

        const currentVal = (document.getElementById(type + '-search')?.value || '').toUpperCase();
        const query = filterText.trim().toLowerCase();
        let html = '';

        // Pinned Section
        const matchingPinned = pinnedCurrencies.filter(c => {
            if (!allCurrencyCodes.includes(c)) return false;
            const name = getCurrencyFullName(c).toLowerCase();
            return c.toLowerCase().includes(query) || name.includes(query);
        });

        if (matchingPinned.length > 0) {
            html += `<div class="px-3 py-1.5 text-xs font-medium theme-text-muted bg-[#EAE6DD]/60">${fxI18n.popular}</div>`;
            matchingPinned.forEach(c => {
                const isSelected = c === currentVal;
                html += `
                    <div role="option" tabindex="-1" data-code="${c}" aria-selected="${isSelected}" onclick="selectCurrency('${type}', '${c}')" class="combobox-opt px-3 py-2 text-xs font-mono flex items-center justify-between hover:bg-[#141413] hover:text-[#F3F1EC] cursor-pointer transition-colors ${isSelected ? 'bg-[#EAE6DD] text-[#9A4E1C] font-medium' : ''}">
                        <span class="font-medium">${c}</span>
                        <span class="text-[11px] truncate max-w-[140px] opacity-75 font-sans">${getCurrencyFullName(c)}</span>
                    </div>
                `;
            });
        }

        // All World Currencies Section
        const matchingAll = allCurrencyCodes.filter(c => {
            const name = getCurrencyFullName(c).toLowerCase();
            return c.toLowerCase().includes(query) || name.includes(query);
        });

        if (matchingAll.length > 0) {
            html += `<div class="px-3 py-1.5 text-xs font-medium theme-text-muted bg-[#EAE6DD]/60">${fxI18n.allCurrencies} (${matchingAll.length})</div>`;
            matchingAll.forEach(c => {
                const isSelected = c === currentVal;
                html += `
                    <div role="option" tabindex="-1" data-code="${c}" aria-selected="${isSelected}" onclick="selectCurrency('${type}', '${c}')" class="combobox-opt px-3 py-2 text-xs font-mono flex items-center justify-between hover:bg-[#141413] hover:text-[#F3F1EC] cursor-pointer transition-colors ${isSelected ? 'bg-[#EAE6DD] text-[#9A4E1C] font-medium' : ''}">
                        <span class="font-medium">${c}</span>
                        <span class="text-[11px] truncate max-w-[140px] opacity-75 font-sans">${getCurrencyFullName(c)}</span>
                    </div>
                `;
            });
        }

        if (matchingPinned.length === 0 && matchingAll.length === 0) {
            html = `<div class="p-3 text-xs theme-text-muted text-center font-sans">${fxI18n.noMatchingCurrency}</div>`;
        }

        dropdown.innerHTML = html;
        highlightedIdx[type] = -1;
    }

    let highlightedIdx = { from: -1, to: -1 };

    function toggleCombobox(type) {
        const dropdown = document.getElementById(type + '-dropdown');
        const input = document.getElementById(type + '-search');
        const otherType = type === 'from' ? 'to' : 'from';
        document.getElementById(otherType + '-dropdown')?.classList.add('hidden');
        document.getElementById(otherType + '-search')?.setAttribute('aria-expanded', 'false');

        if (dropdown.classList.contains('hidden')) {
            renderDropdownOptions(type);
            dropdown.classList.remove('hidden');
            input?.setAttribute('aria-expanded', 'true');
        } else {
            dropdown.classList.add('hidden');
            input?.setAttribute('aria-expanded', 'false');
        }
    }

    function filterCombobox(type) {
        const input = document.getElementById(type + '-search');
        renderDropdownOptions(type, input.value);
        document.getElementById(type + '-dropdown')?.classList.remove('hidden');
        input?.setAttribute('aria-expanded', 'true');
    }

    function selectCurrency(type, code) {
        const input = document.getElementById(type + '-search');
        input.value = code;
        document.getElementById(type + '-dropdown')?.classList.add('hidden');
        input?.setAttribute('aria-expanded', 'false');
        runFullCurrencyCalculation();
        loadHistoricalTrend();

        const from = (document.getElementById('from-search').value || 'USD').toUpperCase();
        const to = (document.getElementById('to-search').value || 'IDR').toUpperCase();
        saveRecentPair(from, to);
    }

    // Accessible keyboard navigation for comboboxes
    function setupKeyboardCombobox(type) {
        const input = document.getElementById(type + '-search');
        const dropdown = document.getElementById(type + '-dropdown');
        if (!input || !dropdown) return;

        input.addEventListener('keydown', (e) => {
            const isHidden = dropdown.classList.contains('hidden');
            const options = dropdown.querySelectorAll('.combobox-opt');

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (isHidden) {
                    toggleCombobox(type);
                }
                const newOpts = dropdown.querySelectorAll('.combobox-opt');
                if (newOpts.length > 0) {
                    highlightedIdx[type] = (highlightedIdx[type] + 1) % newOpts.length;
                    updateComboboxHighlight(type, newOpts);
                }
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (isHidden) {
                    toggleCombobox(type);
                }
                const newOpts = dropdown.querySelectorAll('.combobox-opt');
                if (newOpts.length > 0) {
                    highlightedIdx[type] = (highlightedIdx[type] - 1 + newOpts.length) % newOpts.length;
                    updateComboboxHighlight(type, newOpts);
                }
            } else if (e.key === 'Enter') {
                if (!isHidden && highlightedIdx[type] >= 0 && options[highlightedIdx[type]]) {
                    e.preventDefault();
                    options[highlightedIdx[type]].click();
                }
            } else if (e.key === 'Escape') {
                dropdown.classList.add('hidden');
                input.setAttribute('aria-expanded', 'false');
                highlightedIdx[type] = -1;
            }
        });
    }

    function updateComboboxHighlight(type, options) {
        options.forEach((opt, idx) => {
            if (idx === highlightedIdx[type]) {
                opt.classList.add('bg-[#141413]', 'text-[#F3F1EC]');
                opt.scrollIntoView({ block: 'nearest' });
            } else {
                opt.classList.remove('bg-[#141413]', 'text-[#F3F1EC]');
            }
        });
    }

    // Recent pairs management via localStorage
    const RECENT_PAIRS_KEY = 'cargotrace_recent_currency_pairs';

    function getRecentPairs() {
        try {
            const raw = localStorage.getItem(RECENT_PAIRS_KEY);
            if (raw) {
                const parsed = JSON.parse(raw);
                if (Array.isArray(parsed) && parsed.length > 0) {
                    return parsed;
                }
            }
        } catch (e) {}
        return [
            { from: 'USD', to: 'IDR' },
            { from: 'EUR', to: 'IDR' },
            { from: 'USD', to: 'EUR' },
            { from: 'USD', to: 'INR' },
            { from: 'INR', to: 'IDR' }
        ];
    }

    function saveRecentPair(from, to) {
        if (!from || !to || from === to) return;
        try {
            let pairs = getRecentPairs().filter(p => !(p.from === from && p.to === to));
            pairs.unshift({ from, to });
            pairs = pairs.slice(0, 5);
            localStorage.setItem(RECENT_PAIRS_KEY, JSON.stringify(pairs));
            renderRecentPairs();
        } catch (e) {}
    }

    function applyRecentPair(from, to) {
        const fromInput = document.getElementById('from-search');
        const toInput = document.getElementById('to-search');
        if (fromInput) fromInput.value = from;
        if (toInput) toInput.value = to;
        runFullCurrencyCalculation();
        loadHistoricalTrend();
        saveRecentPair(from, to);
    }

    function renderRecentPairs() {
        const container = document.getElementById('recent-pairs-container');
        if (!container) return;
        const pairs = getRecentPairs();
        if (pairs.length === 0) {
            container.innerHTML = '';
            return;
        }

        let html = `
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="text-xs theme-text-muted font-medium">${fxI18n.recentPairs}</span>
        `;
        pairs.forEach(p => {
            html += `
                <button
                    type="button"
                    onclick="applyRecentPair('${p.from}', '${p.to}')"
                    class="px-2.5 py-1 rounded-lg theme-card-elevated border theme-border font-mono text-xs font-medium text-[#141413] hover:border-[#9A4E1C] hover:text-[#9A4E1C] transition-colors cursor-pointer"
                >
                    ${p.from} &rarr; ${p.to}
                </button>
            `;
        });
        html += `</div>`;
        container.innerHTML = html;
    }

    // Close dropdowns on outside click
    document.addEventListener('click', (e) => {
        if (!e.target.closest('#from-search') && !e.target.closest('#from-dropdown')) {
            document.getElementById('from-dropdown')?.classList.add('hidden');
            document.getElementById('from-search')?.setAttribute('aria-expanded', 'false');
        }
        if (!e.target.closest('#to-search') && !e.target.closest('#to-dropdown')) {
            document.getElementById('to-dropdown')?.classList.add('hidden');
            document.getElementById('to-search')?.setAttribute('aria-expanded', 'false');
        }
    });

    function swapFullCurrencies() {
        const fromInput = document.getElementById('from-search');
        const toInput = document.getElementById('to-search');
        const temp = fromInput.value;
        fromInput.value = toInput.value;
        toInput.value = temp;
        runFullCurrencyCalculation();
        loadHistoricalTrend();
        saveRecentPair(fromInput.value, toInput.value);
    }

    function runFullCurrencyCalculation() {
        const amount = parseFloat(document.getElementById('calc-amount').value) || 0;
        const from = (document.getElementById('from-search').value || 'USD').toUpperCase();
        const to = (document.getElementById('to-search').value || 'IDR').toUpperCase();

        const rateFrom = globalRates[from] || 1.0;
        const rateTo = globalRates[to] || 1.0;

        const effectiveRate = rateFrom > 0 ? (rateTo / rateFrom) : 1.0;
        const converted = amount * effectiveRate;

        // Intl.NumberFormat with appropriate decimals
        const decimals = ['IDR', 'JPY', 'KRW', 'VND', 'CLP'].includes(to) ? 0 : 2;
        let formattedValue;
        try {
            formattedValue = new Intl.NumberFormat('en-US', {
                style: 'currency',
                currency: to,
                maximumFractionDigits: decimals,
                minimumFractionDigits: decimals
            }).format(converted);
        } catch (e) {
            formattedValue = `${converted.toLocaleString('en-US', { maximumFractionDigits: decimals })} ${to}`;
        }

        const rateDecimals = ['IDR', 'JPY', 'KRW', 'VND'].includes(to) ? 2 : 4;
        const equation = `1 ${from} = ${effectiveRate.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: rateDecimals })} ${to}`;

        document.getElementById('full-calc-details').innerText = equation;
        document.getElementById('full-calc-result').innerText = formattedValue;
        document.getElementById('full-calc-currency-name').innerText = getCurrencyFullName(to);
    }

    // Matrix toggling: user picks 3 - 8 currencies
    function toggleMatrixCurrency(code) {
        let current = [...activeMatrixCurrencies];
        if (current.includes(code)) {
            if (current.length <= 3) {
                alert(fxI18n.minCurrenciesAlert);
                return;
            }
            current = current.filter(c => c !== code);
        } else {
            if (current.length >= 8) {
                alert(fxI18n.maxCurrenciesAlert);
                return;
            }
            current.push(code);
        }

        const url = new URL(window.location.href);
        url.searchParams.set('matrix', current.join(','));
        window.location.href = url.toString();
    }

    // 30-Day Historical Chart (Chart.js via Frankfurter)
    let historyChartInstance = null;

    async function loadHistoricalTrend() {
        const from = (document.getElementById('from-search').value || 'USD').toUpperCase();
        const to = (document.getElementById('to-search').value || 'EUR').toUpperCase();
        const chartCard = document.getElementById('history-chart-card');
        const notice = document.getElementById('history-unavailable-notice');

        // Frankfurter check: only if both currencies supported
        if (!frankfurterCurrencies.includes(from) || !frankfurterCurrencies.includes(to) || from === to) {
            chartCard?.classList.add('hidden');
            notice?.classList.remove('hidden');
            return;
        }

        chartCard?.classList.remove('hidden');
        notice?.classList.add('hidden');
        document.getElementById('history-pair-label').innerText = `${from} / ${to}`;

        try {
            const res = await fetch(`/api/currency/history?from=${encodeURIComponent(from)}&to=${encodeURIComponent(to)}&days=30`);
            const json = await res.json();
            const data = json.data;

            if (!data || !Array.isArray(data) || data.length === 0) {
                chartCard?.classList.add('hidden');
                notice?.classList.remove('hidden');
                return;
            }

            renderChart(data.map(d => d.date), data.map(d => d.rate), `${from} → ${to}`);
        } catch (e) {
            console.warn('Failed to load history trend:', e);
            chartCard?.classList.add('hidden');
        }
    }

    function renderChart(labels, values, label) {
        const ctx = document.getElementById('currencyHistoryChart');
        if (!ctx) return;

        if (historyChartInstance) {
            historyChartInstance.destroy();
        }

        const lineColor = '#9A4E1C';
        const gridColor = 'rgba(20, 20, 19, 0.07)';
        const textColor = '#6B6760';

        historyChartInstance = new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels.map(l => l.slice(5)), // MM-DD
                datasets: [{
                    label: label,
                    data: values,
                    borderColor: lineColor,
                    backgroundColor: 'rgba(154, 78, 28, 0.08)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.3,
                    pointRadius: 2,
                    pointBackgroundColor: lineColor,
                    pointHoverRadius: 5
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        mode: 'index',
                        intersect: false,
                        backgroundColor: '#141413',
                        borderColor: 'rgba(243, 241, 236, 0.14)',
                        borderWidth: 1,
                        titleColor: '#F3F1EC',
                        bodyColor: '#B5B0A6',
                        padding: 8,
                        callbacks: {
                            label: (ctx) => `${fxI18n.rateLabel}: ${ctx.parsed.y.toFixed(4)}`
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { color: gridColor },
                        ticks: { color: textColor, font: { family: "'JetBrains Mono', monospace", size: 10 } }
                    },
                    y: {
                        grid: { color: gridColor },
                        ticks: { color: textColor, font: { family: "'JetBrains Mono', monospace", size: 10 } }
                    }
                }
            }
        });
    }

    // Initialize on page load
    document.addEventListener('DOMContentLoaded', () => {
        setupKeyboardCombobox('from');
        setupKeyboardCombobox('to');
        renderRecentPairs();
        runFullCurrencyCalculation();
        loadHistoricalTrend();
    });

    window.addEventListener('cargotrace:theme-change', () => {
        loadHistoricalTrend();
    });
</script>
@endsection
