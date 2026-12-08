@extends('layouts.app')

@section('content')
<div class="p-6 sm:p-8 space-y-8 max-w-[1600px] mx-auto">
    <!-- Header with Source Status & Search Form -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-6 border-b theme-border">
        <div>
            <div class="flex flex-wrap items-center gap-2.5">
                <span class="text-xs font-mono font-medium text-[#9A4E1C] px-2.5 py-0.5 rounded-full bg-[#EAE6DD]/80 border border-[#9A4E1C]/20">
                    {{ __('Multimodal freight RSS wire') }}
                </span>
                <x-data-source-badge :source="$dataSource" />
                <span class="text-xs px-2.5 py-0.5 rounded-full bg-[#FAF8F4] theme-text-secondary border theme-border">
                    {{ __('context only, not a delay prediction') }}
                </span>
                @if(isset($dataTimestamp) && $dataTimestamp)
                    <span class="text-xs theme-text-muted font-mono">
                        {{ __('Updated :time', ['time' => \Carbon\Carbon::parse($dataTimestamp)->format('M d, H:i')]) }}
                    </span>
                @endif
            </div>
            <h1 class="font-display text-2xl sm:text-3xl font-normal theme-heading tracking-[-0.02em] mt-2">
                {{ __('Freight News') }}
            </h1>
            <p class="text-xs sm:text-sm theme-text-secondary mt-1">
                {{ __('Global industry bulletins covering ocean shipping, air cargo capacity, road haulage corridors, and international trade hubs.') }}
            </p>
        </div>

        <!-- Search Bar & Source Filter Form -->
        <form method="GET" action="{{ route('news.index') }}" class="flex flex-wrap items-center gap-2">
            @if(($selectedMode ?? 'ALL') !== 'ALL')
                <input type="hidden" name="mode" value="{{ $selectedMode }}">
            @endif
            @if($selectedCategory !== 'all')
                <input type="hidden" name="category" value="{{ $selectedCategory }}">
            @endif

            <div class="relative min-w-[200px]">
                <input
                    type="text"
                    name="q"
                    value="{{ $searchQuery }}"
                    placeholder="{{ __('Search freight news...') }}"
                    class="w-full pl-8 pr-3 py-2 rounded-lg theme-input border theme-border text-xs focus:outline-none focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30"
                >
                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 theme-text-muted">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </div>
            </div>

            <!-- Source Dropdown -->
            <select
                name="source"
                onchange="this.form.submit()"
                class="px-3 py-2 rounded-lg theme-input border theme-border text-xs font-medium focus:outline-none focus:border-[#9A4E1C] cursor-pointer"
            >
                <option value="all">{{ __('All sources') }}</option>
                @foreach($sources as $s)
                    <option value="{{ $s }}" {{ strcasecmp($selectedSource, $s) === 0 ? 'selected' : '' }}>
                        {{ $s }}
                    </option>
                @endforeach
            </select>

            <button
                type="submit"
                class="px-3.5 py-2 rounded-lg bg-[#141413] hover:bg-[#9A4E1C] text-[#F3F1EC] text-xs font-medium transition-colors cursor-pointer"
            >
                {{ __('Filter') }}
            </button>
            @if(!empty($searchQuery) || $selectedSource !== 'all' || $selectedCategory !== 'all' || $onlyRelevant || ($selectedMode ?? 'ALL') !== 'ALL')
                <a
                    href="{{ route('news.index') }}"
                    class="px-2.5 py-2 rounded-lg theme-card-elevated border theme-border text-xs theme-text-secondary hover:theme-heading hover:bg-[#EAE6DD] transition-colors"
                    title="{{ __('Clear filters') }}"
                >
                    {{ __('Reset') }}
                </a>
            @endif
        </form>
    </div>

    <!-- Mode Filter Chips (All, Sea, Air, Road) -->
    <div class="flex flex-wrap items-center gap-2">
        @php
            $currentMode = $selectedMode ?? 'ALL';
            $modeChips = [
                'ALL' => ['label' => __('All'), 'count' => $modeCounts['ALL'] ?? count($allNews)],
                'SEA' => ['label' => __('Sea'), 'count' => $modeCounts['SEA'] ?? 0],
                'AIR' => ['label' => __('Air'), 'count' => $modeCounts['AIR'] ?? 0],
                'ROAD' => ['label' => __('Road'), 'count' => $modeCounts['ROAD'] ?? 0],
            ];
        @endphp
        @foreach($modeChips as $mKey => $mChip)
            @php
                $isActiveMode = $currentMode === $mKey;
                $chipParams = array_merge(request()->except(['mode', 'page']), $mKey === 'ALL' ? [] : ['mode' => $mKey]);
            @endphp
            <a
                href="{{ route('news.index', $chipParams) }}"
                class="px-3.5 py-1.5 rounded-full text-xs font-medium transition-colors whitespace-nowrap border inline-flex items-center gap-2 {{ $isActiveMode ? 'bg-[#141413] text-[#F3F1EC] border-[#141413]' : 'theme-card-elevated theme-border theme-text-secondary hover:theme-heading hover:border-[#141413]/30' }}"
            >
                <x-mode-icon :mode="$mKey" class="w-3.5 h-3.5" />
                <span>{{ $mChip['label'] }}</span>
                <span class="px-1.5 py-0.2 rounded-full text-[10px] font-mono tabular-nums {{ $isActiveMode ? 'bg-white/15 text-[#F3F1EC]' : 'bg-[#EAE6DD] text-[#4A4843]' }}">
                    {{ $mChip['count'] }}
                </span>
            </a>
        @endforeach
    </div>

    <!-- Category Filter Pills & Relevant Switcher -->
    <div class="flex items-center gap-2 overflow-x-auto pb-1 focus:outline-none">
        <!-- Relevant to your shipments pill -->
        @if($relevantCount > 0)
            <a
                href="{{ route('news.index', array_merge(request()->except(['relevant', 'page']), $onlyRelevant ? [] : ['relevant' => 1])) }}"
                class="px-3.5 py-1.5 rounded-full text-xs font-medium transition-colors whitespace-nowrap border flex items-center gap-1.5 {{ $onlyRelevant ? 'bg-[#9A4E1C] text-[#F3F1EC] border-[#9A4E1C]' : 'bg-[#FBF4EC] border-[#B06A2B]/25 text-[#9A4E1C] hover:bg-[#EAE6DD]' }}"
            >
                <x-mode-icon mode="BOOKMARK" class="w-3.5 h-3.5" />
                <span>{{ __('Relevant to your shipments') }}</span>
                <span class="text-[10px] font-mono px-1.5 py-0.2 rounded-full {{ $onlyRelevant ? 'bg-white/20 text-[#F3F1EC]' : 'bg-[#EAE6DD] text-[#9A4E1C]' }}">{{ $relevantCount }}</span>
            </a>
        @endif

        <a
            href="{{ route('news.index', array_merge(request()->except(['category', 'page']), ['category' => 'all'])) }}"
            class="px-3.5 py-1.5 rounded-full text-xs font-medium transition-colors whitespace-nowrap border {{ $selectedCategory === 'all' && !$onlyRelevant ? 'bg-[#141413] text-[#F3F1EC] border-[#141413]' : 'theme-card-elevated theme-border theme-text-secondary hover:theme-heading hover:border-[#141413]/30' }}"
        >
            {{ __('All categories') }}
        </a>
        @foreach($categories as $cat)
            <a
                href="{{ route('news.index', array_merge(request()->except(['category', 'page']), ['category' => $cat])) }}"
                class="px-3.5 py-1.5 rounded-full text-xs font-medium transition-colors whitespace-nowrap border {{ strcasecmp($selectedCategory, $cat) === 0 ? 'bg-[#141413] text-[#F3F1EC] border-[#141413]' : 'theme-card-elevated theme-border theme-text-secondary hover:theme-heading hover:border-[#141413]/30' }}"
            >
                {{ $cat }}
            </a>
        @endforeach
    </div>

    <!-- Grid of Freight News Cards with Fixed Aspect Ratio & Lazy Loaded Thumbnails -->
    @if($paginatedNews->isEmpty())
        <div class="p-12 text-center rounded-xl theme-card border theme-border space-y-4">
            <div class="w-12 h-12 rounded-xl theme-card-elevated border theme-border flex items-center justify-center theme-text-muted mx-auto">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/></svg>
            </div>
            <div>
                <h3 class="font-display text-lg font-normal theme-heading">{{ __('No freight news articles found') }}</h3>
                <p class="text-xs theme-text-secondary max-w-md mx-auto mt-1">
                    {{ __('No bulletins match your current query or filter parameters. If external feeds are unreachable, try retrying.') }}
                </p>
            </div>
            <div class="pt-2 flex items-center justify-center gap-3">
                <a href="{{ route('news.index') }}" class="px-4 py-2 rounded-full bg-[#141413] hover:bg-[#9A4E1C] text-[#F3F1EC] text-xs font-medium transition-colors">
                    {{ __('Reset All Filters') }}
                </a>
                <button type="button" onclick="window.location.reload()" class="px-4 py-2 rounded-full theme-card-elevated border theme-border text-xs font-medium theme-heading hover:bg-[#EAE6DD] transition-colors cursor-pointer">
                    {{ __('Retry Feed Connection') }}
                </button>
            </div>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($paginatedNews as $item)
                @php
                    $articleMode = strtoupper((string) ($item['mode'] ?? 'SEA'));
                    $articleModeLabel = match($articleMode) {
                        'AIR' => __('Air'),
                        'ROAD' => __('Road'),
                        default => __('Sea'),
                    };
                @endphp
                <article class="rounded-xl theme-card border theme-border overflow-hidden flex flex-col justify-between hover:border-[#9A4E1C]/40 transition-colors group">
                    <!-- Thumbnail with Fixed Aspect Ratio (16/9) preventing layout shift -->
                    <div class="relative aspect-video w-full bg-[#EAE6DD] overflow-hidden">
                        <img
                            src="{{ $item['thumbnail'] ?? asset('images/news-placeholder.svg') }}"
                            alt="{{ $item['headline'] }}"
                            class="w-full h-full object-cover"
                            loading="lazy"
                            referrerpolicy="no-referrer"
                            onerror="this.onerror=null;this.src='{{ asset('images/news-placeholder.svg') }}';"
                        >
                        <!-- Mode, Category Overlay & Relevant Badge -->
                        <div class="absolute top-3 left-3 right-3 flex items-center justify-between gap-2 pointer-events-none">
                            <div class="flex items-center gap-1.5">
                                <span class="px-2 py-0.5 rounded-md text-[11px] font-mono font-medium bg-[#141413]/90 text-[#F3F1EC] border border-[#F3F1EC]/15">
                                    {{ $articleModeLabel }}
                                </span>
                                <span class="px-2.5 py-0.5 rounded-md text-[11px] font-medium bg-[#141413]/90 text-[#D4914A] border border-[#F3F1EC]/15">
                                    {{ $item['category'] ?? __('Freight & trade') }}
                                </span>
                            </div>
                            @if(!empty($item['is_relevant']))
                                <span class="px-2.5 py-0.5 rounded-md text-[11px] font-medium bg-[#9A4E1C] text-[#F3F1EC] border border-[#F3F1EC]/20 inline-flex items-center gap-1">
                                    <x-mode-icon mode="BOOKMARK" class="w-3 h-3" />
                                    {{ __('Relevant to your shipments') }}
                                </span>
                            @endif
                        </div>
                    </div>

                    <!-- Content Body -->
                    <div class="p-6 flex-1 flex flex-col justify-between space-y-4">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-medium text-[#9A4E1C]">
                                    {{ $item['source'] ?? __('Freight wire') }}
                                </span>
                                <span class="theme-text-muted font-mono text-[11px]">
                                    {{ \Carbon\Carbon::parse($item['published_at'])->format('M d, Y') }}
                                </span>
                            </div>

                            <h2 class="font-display text-lg font-normal theme-heading group-hover:text-[#9A4E1C] transition-colors line-clamp-2 leading-snug">
                                <a href="{{ $item['url'] ?? '#' }}" target="_blank" rel="noopener noreferrer">
                                    {{ $item['headline'] }}
                                </a>
                            </h2>

                            <p class="text-xs theme-text-secondary leading-relaxed line-clamp-3">
                                {{ $item['summary'] }}
                            </p>
                        </div>

                        <!-- Read Link (Source, Diff time, External Link) -->
                        <div class="pt-3 border-t theme-border flex items-center justify-between">
                            <span class="text-[11px] font-mono theme-text-muted">
                                {{ \Carbon\Carbon::parse($item['published_at'])->diffForHumans() }}
                            </span>
                            <a
                                href="{{ $item['url'] ?? '#' }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-1.5 text-xs font-medium text-[#141413] hover:text-[#9A4E1C] transition-colors group/link"
                            >
                                <span>{{ __('Read full report') }}</span>
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                </svg>
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <!-- Pagination Links -->
        <div class="pt-6 border-t theme-border flex justify-center">
            {{ $paginatedNews->links() }}
        </div>
    @endif
</div>
@endsection
