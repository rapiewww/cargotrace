@extends('layouts.app')

@section('content')
@php
    $decimals = strtoupper($invoice->currency_code) === 'IDR' ? 0 : 2;
    $statusBadge = match($invoice->status) {
        'PAID' => 'bg-[#EEF4F0] text-[#3D6B52] border-[#3D6B52]/20',
        'ISSUED' => 'bg-[#FBF4EC] text-[#9A4E1C] border-[#B06A2B]/25',
        default => 'bg-[#FAF8F4] text-[#4A4843] border-[#141413]/14',
    };
@endphp
<div class="px-4 sm:px-6 lg:px-8 py-8 space-y-6 max-w-6xl mx-auto">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b theme-border">
        <div>
            <div class="flex items-center space-x-2 text-xs theme-text-muted font-mono mb-1.5">
                <a href="{{ route('invoices.index') }}" class="hover:text-[#9A4E1C] transition-colors">{{ __('Invoices & Billing') }}</a>
                <span>&rarr;</span>
                <span class="text-[#9A4E1C]">{{ $invoice->invoice_number }}</span>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="font-display text-2xl sm:text-3xl font-normal tracking-[-0.02em] theme-heading">
                    {{ $invoice->invoice_number }}
                </h1>
                <span class="px-3 py-1 rounded-full text-xs font-mono font-medium uppercase border {{ $statusBadge }}">
                    {{ $invoice->status }}
                </span>
                @if($invoice->receipt_number)
                    <span class="px-3 py-1 rounded-full text-xs font-mono bg-[#EEF4F0] text-[#3D6B52] border border-[#3D6B52]/20">
                        {{ $invoice->receipt_number }}
                    </span>
                @endif
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('invoices.pdf', $invoice) }}" class="min-h-[44px] px-4 py-2.5 rounded-lg theme-card-elevated hover:bg-[#EAE6DD] theme-heading border theme-border text-xs font-medium inline-flex items-center gap-1.5 transition-colors">
                <svg class="w-4 h-4 text-[#9A4E1C]" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <span>{{ __('Invoice PDF') }}</span>
            </a>

            @if($invoice->status === 'PAID')
                <a href="{{ route('invoices.receipt-pdf', $invoice) }}" class="min-h-[44px] px-4 py-2.5 rounded-lg bg-[#EEF4F0] hover:bg-[#3D6B52] text-[#3D6B52] hover:text-white border border-[#3D6B52]/25 text-xs font-medium inline-flex items-center gap-1.5 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>{{ __('Official Receipt PDF') }}</span>
                </a>
            @endif

            @if($invoice->shipment)
                <a href="{{ route('shipments.show', $invoice->shipment) }}" class="min-h-[44px] px-5 py-2.5 rounded-full bg-[#141413] hover:bg-[#9A4E1C] text-[#F3F1EC] font-mono text-xs font-medium inline-flex items-center transition-colors">
                    {{ $invoice->shipment->tracking_number }} &rarr;
                </a>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Left: Commercial Invoice Document & Line Items -->
        <div class="lg:col-span-7 space-y-6">
            <x-card class="space-y-5">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pb-4 border-b theme-border text-xs">
                    <div class="space-y-1">
                        <span class="text-[11px] theme-text-muted font-medium block">{{ __('Billed To') }}</span>
                        <span class="font-medium theme-heading block">{{ $invoice->customer?->company_name ?? $invoice->customer?->name }}</span>
                        <span class="font-mono text-[11px] theme-text-secondary block">{{ $invoice->customer?->email }}</span>
                        <span class="font-mono text-[11px] theme-text-muted block">
                            {{ __('Tax ID:') }} {{ $invoice->customer?->tax_id ?? __('Standard Account') }}
                        </span>
                    </div>
                    <div class="space-y-1 sm:text-right font-mono text-[11px]">
                        <span class="font-sans text-[11px] theme-text-muted font-medium block">{{ __('Invoice Metadata') }}</span>
                        <div class="theme-heading">{{ __('Incoterms:') }} {{ $invoice->incoterms }}</div>
                        <div class="theme-text-secondary">{{ __('Issued:') }} {{ $invoice->created_at?->format('d M Y') }}</div>
                        <div class="theme-text-secondary">{{ __('Due Date:') }} {{ $invoice->due_date?->format('d M Y') }}</div>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b theme-border theme-text-muted uppercase text-[10px] font-mono">
                                <th class="pb-2.5">{{ __('Code') }}</th>
                                <th class="pb-2.5">{{ __('Charge Description') }}</th>
                                <th class="pb-2.5 text-right">{{ __('Amount (:curr)', ['curr' => $invoice->currency_code]) }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y theme-border">
                            @foreach((array) $invoice->line_items as $item)
                                <tr>
                                    <td class="py-3 font-mono text-[11px] theme-text-muted">{{ $item['code'] ?? 'ITEM' }}</td>
                                    <td class="py-3 theme-heading pr-3">{{ $item['description'] ?? '' }}</td>
                                    <td class="py-3 text-right font-mono tabular-nums theme-heading">
                                        {{ number_format((float) ($item['amount'] ?? 0), $decimals) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="p-4 rounded-xl theme-card-elevated border theme-border flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div class="text-xs font-mono theme-text-secondary">
                        {{ __('FX Equivalents:') }} ${{ number_format((float) $invoice->usd_equivalent_amount, 2) }} USD &bull; Rp {{ number_format((float) $invoice->idr_equivalent_amount, 0) }} IDR
                    </div>
                    <div class="text-right">
                        <span class="text-[11px] theme-text-muted block">{{ __('Invoice Total') }}</span>
                        <span class="font-display text-2xl text-[#9A4E1C] tabular-nums">
                            {{ number_format((float) $invoice->total_amount, $decimals) }} {{ $invoice->currency_code }}
                        </span>
                    </div>
                </div>
            </x-card>

            <!-- Payment Transaction Audit Table -->
            <x-card :title="__('Payment Gateway Attempts')" class="space-y-3">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b theme-border theme-text-muted uppercase text-[10px] font-mono">
                                <th class="pb-2 pr-4">{{ __('Reference') }}</th>
                                <th class="pb-2 pr-4">{{ __('Gateway') }}</th>
                                <th class="pb-2 px-4 text-right">{{ __('Settlement') }}</th>
                                <th class="pb-2 pl-4">{{ __('Status') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y theme-border font-mono text-[11px]">
                            @forelse($invoice->transactions as $tx)
                                <tr>
                                    <td class="py-2.5 pr-4 theme-heading whitespace-nowrap">
                                        {{ $tx->transaction_reference }}
                                        @if($tx->gateway_transaction_id)
                                            <span class="block text-[10px] theme-text-muted">{{ $tx->gateway_transaction_id }}</span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 pr-4 theme-text-secondary whitespace-nowrap">
                                        {{ $tx->gateway }} ({{ $tx->payment_method_type ?? $tx->gateway_mode }})
                                    </td>
                                    <td class="py-2.5 px-4 text-right tabular-nums theme-heading whitespace-nowrap">
                                        {{ number_format((float) $tx->settlement_amount, $tx->settlement_currency === 'IDR' ? 0 : 2) }} {{ $tx->settlement_currency }}
                                    </td>
                                    <td class="py-2.5 pl-4 whitespace-nowrap">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] border {{ $tx->status === 'SUCCEEDED' ? 'bg-[#EEF4F0] text-[#3D6B52] border-[#3D6B52]/20' : ($tx->status === 'FAILED' ? 'bg-[#FAF0F0] text-[#9E3B3B] border-[#9E3B3B]/25' : 'bg-[#FBF4EC] text-[#9A4E1C] border-[#B06A2B]/25') }}">
                                            {{ $tx->status }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-6 text-center font-sans theme-text-muted">
                                        {{ __('No payment attempts recorded yet.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-card>
        </div>

        <!-- Right: Dual Gateway Settlement Panel -->
        <div class="lg:col-span-5 space-y-6">
            @if($invoice->status === 'ISSUED')
                @can('pay', $invoice)
                    <x-card :title="__('Pay Commercial Invoice')" :subtitle="__('Choose International Card (Stripe) or Indonesian Payment (Midtrans)')" class="space-y-4">
                        <!-- Option 1: Midtrans (IDR) -->
                        <form action="{{ route('invoices.checkout', $invoice) }}" method="POST" class="p-4 rounded-xl theme-card-elevated border theme-border space-y-3">
                            @csrf
                            <input type="hidden" name="gateway" value="MIDTRANS">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <span class="text-xs font-medium theme-heading block">{{ __('Midtrans Snap (IDR)') }}</span>
                                    <span class="text-[11px] theme-text-secondary block">{{ __('QRIS, BCA Virtual Account, Mandiri Bill, BNI VA') }}</span>
                                </div>
                                <span class="font-mono text-sm font-medium text-[#9A4E1C] tabular-nums">
                                    Rp {{ number_format($midtransPreview['amount'], 0) }}
                                </span>
                            </div>
                            <button type="submit" class="w-full min-h-[44px] py-2.5 rounded-full bg-[#141413] hover:bg-[#9A4E1C] text-[#F3F1EC] font-medium text-xs transition-colors cursor-pointer">
                                {{ __('Pay with Midtrans (IDR)') }}
                            </button>
                        </form>

                        <!-- Option 2: Stripe (USD/EUR) -->
                        <form action="{{ route('invoices.checkout', $invoice) }}" method="POST" class="p-4 rounded-xl theme-card-elevated border theme-border space-y-3">
                            @csrf
                            <input type="hidden" name="gateway" value="STRIPE">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <span class="text-xs font-medium theme-heading block">{{ __('Stripe Checkout (:curr)', ['curr' => $stripePreview['currency']]) }}</span>
                                    <span class="text-[11px] theme-text-secondary block">{{ __('International Corporate Card & Wire Settlement') }}</span>
                                </div>
                                <span class="font-mono text-sm font-medium text-[#9A4E1C] tabular-nums">
                                    {{ number_format($stripePreview['amount'], 2) }} {{ $stripePreview['currency'] }}
                                </span>
                            </div>
                            <button type="submit" class="w-full min-h-[44px] py-2.5 rounded-full bg-white hover:bg-[#141413] text-[#141413] hover:text-[#F3F1EC] border border-[#141413]/20 font-medium text-xs transition-colors cursor-pointer">
                                {{ __('Pay with Stripe (:curr)', ['curr' => $stripePreview['currency']]) }}
                            </button>
                        </form>
                    </x-card>
                @else
                    <x-card :title="__('Awaiting Customer Payment')" class="space-y-3 text-xs">
                        <p class="theme-text-secondary">
                            {{ __('This invoice is issued to :company. Payment via Stripe or Midtrans will automatically confirm the shipment booking.', ['company' => $invoice->customer?->company_name ?? $invoice->customer?->name]) }}
                        </p>
                        @can('cancel', $invoice)
                            <form action="{{ route('invoices.cancel', $invoice) }}" method="POST" onsubmit="return confirm(@js(__('Cancel this unpaid invoice?')));">
                                @csrf
                                <button type="submit" class="w-full min-h-[44px] py-2 rounded-lg bg-[#FAF0F0] hover:bg-[#9E3B3B] text-[#9E3B3B] hover:text-white border border-[#9E3B3B]/25 font-medium text-xs transition-colors cursor-pointer">
                                    {{ __('Void Unpaid Invoice') }}
                                </button>
                            </form>
                        @endcan
                    </x-card>
                @endcan
            @elseif($invoice->status === 'PAID')
                <x-card :title="__('Settlement Confirmed')" class="space-y-3 text-xs bg-[#EEF4F0] border-[#3D6B52]/25">
                    <div class="font-mono space-y-1.5 text-[#141413]">
                        <div><strong>{{ __('Receipt:') }}</strong> {{ $invoice->receipt_number }}</div>
                        <div><strong>{{ __('Gateway:') }}</strong> {{ $invoice->paid_gateway }}</div>
                        <div><strong>{{ __('Reference:') }}</strong> {{ $invoice->paid_reference }}</div>
                        <div><strong>{{ __('Settled:') }}</strong> {{ $invoice->paid_at?->format('d M Y H:i') }} UTC</div>
                    </div>
                    @if($invoice->shipment)
                        <a href="{{ route('shipments.show', $invoice->shipment) }}" class="w-full min-h-[44px] py-2.5 rounded-full bg-[#3D6B52] hover:bg-[#141413] text-white font-medium text-xs flex items-center justify-center transition-colors">
                            {{ __('Track Provisioned Shipment :tracking', ['tracking' => $invoice->shipment->tracking_number]) }}
                        </a>
                    @endif
                </x-card>
            @endif

            @if($invoice->freightQuote)
                <x-card :title="__('Linked Quotation')" class="space-y-2 text-xs">
                    <div class="flex items-center justify-between font-mono">
                        <a href="{{ route('quotes.show', $invoice->freightQuote) }}" class="text-[#9A4E1C] hover:underline font-medium">{{ $invoice->freightQuote->quote_number }}</a>
                        <span class="theme-text-muted">{{ $invoice->freightQuote->transport_mode }}</span>
                    </div>
                    <p class="theme-text-secondary">{{ $invoice->freightQuote->commodity_description }}</p>
                </x-card>
            @endif
        </div>
    </div>
</div>
@endsection
