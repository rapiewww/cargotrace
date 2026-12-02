@extends('layouts.app')

@section('content')
<div class="px-4 sm:px-6 lg:px-8 py-8 space-y-6 max-w-[1600px] mx-auto">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="font-display text-2xl sm:text-3xl font-normal tracking-[-0.02em] theme-heading">
                    {{ __('Freight Quotations') }}
                </h1>
                <span class="text-xs px-2.5 py-0.5 rounded-full bg-[#FAF8F4] text-[#4A4843] border border-[#141413]/14 font-mono">
                    {{ __(':count Quotes', ['count' => $quotes->total()]) }}
                </span>
            </div>
            <p class="text-xs sm:text-sm theme-text-secondary mt-1">
                {{ __('Request multimodal spice & botanical rate estimates, review operator approvals, and convert confirmed bookings.') }}
            </p>
        </div>

        <a href="{{ route('quotes.create') }}" class="min-h-[44px] px-5 py-2.5 rounded-full bg-[#141413] hover:bg-[#9A4E1C] text-[#F3F1EC] font-medium text-xs inline-flex items-center justify-center gap-1.5 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            <span>{{ __('Request Freight Quote') }}</span>
        </a>
    </div>

    <!-- Summary Strip -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <x-card class="space-y-1">
            <span class="text-[11px] theme-text-muted font-medium block">{{ __('Total Quotes') }}</span>
            <span class="font-display text-2xl theme-heading tabular-nums block">{{ $stats['total'] }}</span>
        </x-card>
        <x-card class="space-y-1">
            <span class="text-[11px] theme-text-muted font-medium block">{{ __('Awaiting Operator Review') }}</span>
            <span class="font-display text-2xl text-[#9A4E1C] tabular-nums block">{{ $stats['submitted'] }}</span>
        </x-card>
        <x-card class="space-y-1">
            <span class="text-[11px] theme-text-muted font-medium block">{{ __('Approved & Converted') }}</span>
            <span class="font-display text-2xl text-[#3D6B52] tabular-nums block">{{ $stats['approved'] }}</span>
        </x-card>
    </div>

    <!-- Filter Bar -->
    <x-card>
        <form method="GET" action="{{ route('quotes.index') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-4 text-xs">
            <div class="space-y-1.5">
                <label for="quote-search" class="text-xs theme-text-secondary font-medium block">{{ __('Search Quote or Commodity') }}</label>
                <input id="quote-search" type="text" name="search" value="{{ request('search') }}" placeholder="QT-2026..." class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg theme-input border theme-border focus:border-[#9A4E1C] focus:outline-none">
            </div>

            <div class="space-y-1.5">
                <label for="quote-status" class="text-xs theme-text-secondary font-medium block">{{ __('Status') }}</label>
                <select id="quote-status" name="status" class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono focus:border-[#9A4E1C] focus:outline-none">
                    <option value="">{{ __('All Statuses') }}</option>
                    @foreach(['SUBMITTED', 'APPROVED', 'CONVERTED', 'REJECTED', 'CANCELLED'] as $st)
                        <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ $st }}</option>
                    @endforeach
                </select>
            </div>

            <div class="space-y-1.5">
                <label for="quote-mode" class="text-xs theme-text-secondary font-medium block">{{ __('Transport Mode') }}</label>
                <select id="quote-mode" name="mode" class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono focus:border-[#9A4E1C] focus:outline-none">
                    <option value="">{{ __('All Modes') }}</option>
                    <option value="SEA" {{ request('mode') === 'SEA' ? 'selected' : '' }}>SEA</option>
                    <option value="AIR" {{ request('mode') === 'AIR' ? 'selected' : '' }}>AIR</option>
                    <option value="ROAD" {{ request('mode') === 'ROAD' ? 'selected' : '' }}>ROAD</option>
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="w-full min-h-[44px] py-2.5 rounded-lg bg-[#141413] hover:bg-[#9A4E1C] text-[#F3F1EC] font-medium text-xs transition-colors cursor-pointer">
                    {{ __('Apply Filters') }}
                </button>
                <a href="{{ route('quotes.index') }}" class="min-h-[44px] px-3.5 py-2.5 rounded-lg theme-card-elevated theme-text-secondary hover:theme-heading border theme-border inline-flex items-center transition-colors">
                    {{ __('Reset') }}
                </a>
            </div>
        </form>
    </x-card>

    <!-- Quotes Table -->
    <x-card :padded="false" class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="theme-card-elevated theme-text-muted uppercase tracking-wider text-[10px] border-b theme-border font-mono">
                    <tr>
                        <th class="py-3.5 px-4">{{ __('Quote No.') }}</th>
                        <th class="py-3.5 px-4">{{ __('Mode & Corridor') }}</th>
                        <th class="py-3.5 px-4">{{ __('Commodity') }}</th>
                        @if(! $user->isCustomer())
                            <th class="py-3.5 px-4">{{ __('Customer') }}</th>
                        @endif
                        <th class="py-3.5 px-4 text-right">{{ __('Quoted Total') }}</th>
                        <th class="py-3.5 px-4">{{ __('Status') }}</th>
                        <th class="py-3.5 px-4 text-right">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y theme-border theme-text-primary">
                    @forelse($quotes as $q)
                        @php
                            $decimals = strtoupper($q->currency_code) === 'IDR' ? 0 : 2;
                            $badgeClass = match($q->status) {
                                'APPROVED', 'CONVERTED' => 'bg-[#EEF4F0] text-[#3D6B52] border-[#3D6B52]/20',
                                'SUBMITTED' => 'bg-[#FBF4EC] text-[#9A4E1C] border-[#B06A2B]/25',
                                'REJECTED' => 'bg-[#FAF0F0] text-[#9E3B3B] border-[#9E3B3B]/25',
                                default => 'bg-[#FAF8F4] text-[#4A4843] border-[#141413]/14',
                            };
                        @endphp
                        <tr class="hover:bg-[#FAF8F4] transition-colors">
                            <td class="py-4 px-4 font-mono">
                                <a href="{{ route('quotes.show', $q) }}" class="font-medium text-[#9A4E1C] hover:underline">{{ $q->quote_number }}</a>
                                <span class="block text-[11px] theme-text-muted">{{ $q->desired_departure_date?->format('d M Y') }}</span>
                            </td>
                            <td class="py-4 px-4">
                                <div class="flex items-center gap-2">
                                    <x-mode-badge :mode="$q->transport_mode" size="xs" />
                                    <span class="font-mono text-[11px] theme-heading">
                                        {{ $q->originLocation?->display_code }} &rarr; {{ $q->destinationLocation?->display_code }}
                                    </span>
                                </div>
                                <span class="text-[11px] theme-text-muted block mt-0.5">
                                    {{ $q->cargo_type }} &bull; {{ number_format((float) $q->total_weight_kg, 0) }} kg &bull; {{ $q->incoterms }}
                                </span>
                            </td>
                            <td class="py-4 px-4 max-w-xs">
                                <span class="font-medium theme-heading block truncate">{{ $q->commodity_description }}</span>
                                <span class="text-[11px] font-mono theme-text-muted">
                                    {{ $q->hs_code ? 'HS '.$q->hs_code : __('General Spice Cargo') }}
                                </span>
                            </td>
                            @if(! $user->isCustomer())
                                <td class="py-4 px-4">
                                    <span class="font-medium theme-heading block">{{ $q->customer?->company_name ?? $q->customer?->name }}</span>
                                    <span class="text-[11px] font-mono theme-text-muted">{{ $q->customer?->trade_account_status }}</span>
                                </td>
                            @endif
                            <td class="py-4 px-4 text-right font-mono tabular-nums">
                                <span class="font-medium theme-heading block">{{ number_format((float) $q->total_amount, $decimals) }} {{ $q->currency_code }}</span>
                                <span class="text-[11px] theme-text-muted">{{ __('Est. :days days', ['days' => $q->estimated_transit_days]) }}</span>
                            </td>
                            <td class="py-4 px-4 font-mono">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-medium uppercase border {{ $badgeClass }}">
                                    {{ $q->status }}
                                </span>
                            </td>
                            <td class="py-4 px-4 text-right whitespace-nowrap space-x-2">
                                <a href="{{ route('quotes.show', $q) }}" class="inline-flex items-center px-3 py-1.5 rounded-lg theme-card-elevated hover:bg-[#141413] hover:text-[#F3F1EC] theme-heading border theme-border text-xs font-medium transition-colors">
                                    {{ __('Review') }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $user->isCustomer() ? 6 : 7 }}" class="py-12 text-center theme-text-muted">
                                {{ __('No freight quotations found matching your filters.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($quotes->hasPages())
            <div class="p-4 border-t theme-border theme-card-elevated">
                {{ $quotes->links() }}
            </div>
        @endif
    </x-card>
</div>
@endsection
