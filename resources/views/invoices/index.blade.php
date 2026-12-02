@extends('layouts.app')

@section('content')
<div class="px-4 sm:px-6 lg:px-8 py-8 space-y-6 max-w-[1600px] mx-auto">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="font-display text-2xl sm:text-3xl font-normal tracking-[-0.02em] theme-heading">
                    {{ __('Commercial Invoices & Billing') }}
                </h1>
                <span class="text-xs px-2.5 py-0.5 rounded-full bg-[#FAF8F4] text-[#4A4843] border border-[#141413]/14 font-mono">
                    {{ __(':count Invoices', ['count' => $invoices->total()]) }}
                </span>
            </div>
            <p class="text-xs sm:text-sm theme-text-secondary mt-1">
                {{ __('Review freight charges, settle invoices via Stripe (USD/EUR) or Midtrans (IDR), and download official PDF receipts.') }}
            </p>
        </div>

        <a href="{{ route('quotes.create') }}" class="min-h-[44px] px-5 py-2.5 rounded-full bg-[#141413] hover:bg-[#9A4E1C] text-[#F3F1EC] font-medium text-xs inline-flex items-center justify-center gap-1.5 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            <span>{{ __('New Quote Request') }}</span>
        </a>
    </div>

    <!-- Billing KPI Strip -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <x-card class="space-y-1">
            <span class="text-[11px] theme-text-muted font-medium block">{{ __('Unpaid Invoices') }}</span>
            <span class="font-display text-2xl text-[#9A4E1C] tabular-nums block">{{ $stats['issued_count'] }}</span>
        </x-card>
        <x-card class="space-y-1">
            <span class="text-[11px] theme-text-muted font-medium block">{{ __('Outstanding Balance (USD Eq.)') }}</span>
            <span class="font-display text-2xl theme-heading tabular-nums block">${{ number_format($stats['outstanding_usd'], 2) }}</span>
        </x-card>
        <x-card class="space-y-1">
            <span class="text-[11px] theme-text-muted font-medium block">{{ __('Settled Invoices') }}</span>
            <span class="font-display text-2xl text-[#3D6B52] tabular-nums block">{{ $stats['paid_count'] }}</span>
        </x-card>
        <x-card class="space-y-1">
            <span class="text-[11px] theme-text-muted font-medium block">{{ __('Total Settled (USD Eq.)') }}</span>
            <span class="font-display text-2xl text-[#3D6B52] tabular-nums block">${{ number_format($stats['paid_usd'], 2) }}</span>
        </x-card>
    </div>

    <!-- Filter Bar -->
    <x-card>
        <form method="GET" action="{{ route('invoices.index') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-4 text-xs">
            <div class="space-y-1.5">
                <label for="inv-search" class="text-xs theme-text-secondary font-medium block">{{ __('Search Invoice or Receipt No.') }}</label>
                <input id="inv-search" type="text" name="search" value="{{ request('search') }}" placeholder="INV-2026..." class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg theme-input border theme-border focus:border-[#9A4E1C] focus:outline-none">
            </div>

            <div class="space-y-1.5">
                <label for="inv-status" class="text-xs theme-text-secondary font-medium block">{{ __('Payment Status') }}</label>
                <select id="inv-status" name="status" class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono focus:border-[#9A4E1C] focus:outline-none">
                    <option value="">{{ __('All Statuses') }}</option>
                    <option value="ISSUED" {{ request('status') === 'ISSUED' ? 'selected' : '' }}>ISSUED (Unpaid)</option>
                    <option value="PAID" {{ request('status') === 'PAID' ? 'selected' : '' }}>PAID</option>
                    <option value="CANCELLED" {{ request('status') === 'CANCELLED' ? 'selected' : '' }}>CANCELLED</option>
                </select>
            </div>

            <div class="space-y-1.5">
                <label for="inv-currency" class="text-xs theme-text-secondary font-medium block">{{ __('Currency') }}</label>
                <select id="inv-currency" name="currency" class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono focus:border-[#9A4E1C] focus:outline-none">
                    <option value="">{{ __('All Currencies') }}</option>
                    <option value="USD" {{ request('currency') === 'USD' ? 'selected' : '' }}>USD</option>
                    <option value="EUR" {{ request('currency') === 'EUR' ? 'selected' : '' }}>EUR</option>
                    <option value="IDR" {{ request('currency') === 'IDR' ? 'selected' : '' }}>IDR</option>
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="w-full min-h-[44px] py-2.5 rounded-lg bg-[#141413] hover:bg-[#9A4E1C] text-[#F3F1EC] font-medium text-xs transition-colors cursor-pointer">
                    {{ __('Filter Invoices') }}
                </button>
                <a href="{{ route('invoices.index') }}" class="min-h-[44px] px-3.5 py-2.5 rounded-lg theme-card-elevated theme-text-secondary hover:theme-heading border theme-border inline-flex items-center transition-colors">
                    {{ __('Reset') }}
                </a>
            </div>
        </form>
    </x-card>

    <!-- Invoices Table -->
    <x-card :padded="false" class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="theme-card-elevated theme-text-muted uppercase tracking-wider text-[10px] border-b theme-border font-mono">
                    <tr>
                        <th class="py-3.5 px-4">{{ __('Invoice No.') }}</th>
                        @if(! $user->isCustomer())
                            <th class="py-3.5 px-4">{{ __('Customer') }}</th>
                        @endif
                        <th class="py-3.5 px-4">{{ __('Reference') }}</th>
                        <th class="py-3.5 px-4 text-right">{{ __('Amount') }}</th>
                        <th class="py-3.5 px-4">{{ __('Status') }}</th>
                        <th class="py-3.5 px-4">{{ __('Due / Paid') }}</th>
                        <th class="py-3.5 px-4 text-right">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y theme-border theme-text-primary">
                    @forelse($invoices as $inv)
                        @php
                            $decimals = strtoupper($inv->currency_code) === 'IDR' ? 0 : 2;
                            $badge = match($inv->status) {
                                'PAID' => 'bg-[#EEF4F0] text-[#3D6B52] border-[#3D6B52]/20',
                                'ISSUED' => 'bg-[#FBF4EC] text-[#9A4E1C] border-[#B06A2B]/25',
                                default => 'bg-[#FAF8F4] text-[#4A4843] border-[#141413]/14',
                            };
                        @endphp
                        <tr class="hover:bg-[#FAF8F4] transition-colors">
                            <td class="py-4 px-4 font-mono">
                                <a href="{{ route('invoices.show', $inv) }}" class="font-medium text-[#9A4E1C] hover:underline block">{{ $inv->invoice_number }}</a>
                                @if($inv->receipt_number)
                                    <span class="text-[11px] text-[#3D6B52]">{{ $inv->receipt_number }}</span>
                                @endif
                            </td>
                            @if(! $user->isCustomer())
                                <td class="py-4 px-4">
                                    <span class="font-medium theme-heading block">{{ $inv->customer?->company_name ?? $inv->customer?->name }}</span>
                                    <span class="text-[11px] font-mono theme-text-muted">{{ $inv->customer?->email }}</span>
                                </td>
                            @endif
                            <td class="py-4 px-4 font-mono text-[11px]">
                                @if($inv->shipment)
                                    <a href="{{ route('shipments.show', $inv->shipment) }}" class="theme-heading hover:text-[#9A4E1C] underline underline-offset-2">{{ $inv->shipment->tracking_number }}</a>
                                @elseif($inv->freightQuote)
                                    <a href="{{ route('quotes.show', $inv->freightQuote) }}" class="theme-heading hover:text-[#9A4E1C] underline underline-offset-2">{{ $inv->freightQuote->quote_number }}</a>
                                @else
                                    <span class="theme-text-muted">-</span>
                                @endif
                                <span class="block theme-text-muted">{{ $inv->incoterms }}</span>
                            </td>
                            <td class="py-4 px-4 text-right font-mono tabular-nums">
                                <span class="font-medium theme-heading block">{{ number_format((float) $inv->total_amount, $decimals) }} {{ $inv->currency_code }}</span>
                                <span class="text-[11px] theme-text-muted">${{ number_format((float) $inv->usd_equivalent_amount, 2) }} USD</span>
                            </td>
                            <td class="py-4 px-4 font-mono">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-medium uppercase border {{ $badge }}">
                                    {{ $inv->status }}
                                </span>
                                @if($inv->paid_gateway)
                                    <span class="block text-[10px] theme-text-muted mt-1">{{ $inv->paid_gateway }}</span>
                                @endif
                            </td>
                            <td class="py-4 px-4 font-mono text-[11px] theme-text-secondary">
                                @if($inv->paid_at)
                                    <span class="text-[#3D6B52]">{{ $inv->paid_at->format('d M Y') }}</span>
                                @else
                                    <span>{{ __('Due :date', ['date' => $inv->due_date?->format('d M Y')]) }}</span>
                                @endif
                            </td>
                            <td class="py-4 px-4 text-right whitespace-nowrap space-x-2">
                                <a href="{{ route('invoices.show', $inv) }}" class="inline-flex items-center px-3 py-1.5 rounded-lg bg-[#141413] hover:bg-[#9A4E1C] text-[#F3F1EC] text-xs font-medium transition-colors">
                                    {{ $inv->status === 'ISSUED' && $user->isCustomer() ? __('Pay / View') : __('View') }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $user->isCustomer() ? 6 : 7 }}" class="py-12 text-center theme-text-muted">
                                {{ __('No commercial invoices found.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($invoices->hasPages())
            <div class="p-4 border-t theme-border theme-card-elevated">
                {{ $invoices->links() }}
            </div>
        @endif
    </x-card>
</div>
@endsection
