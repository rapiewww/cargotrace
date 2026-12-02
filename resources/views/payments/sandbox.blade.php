@extends('layouts.app')

@section('content')
@php
    $isMidtrans = $transaction->gateway === \App\Models\PaymentTransaction::GATEWAY_MIDTRANS;
    $decimals = $transaction->settlement_currency === 'IDR' ? 0 : 2;
@endphp
<div class="px-4 sm:px-6 lg:px-8 py-10 max-w-2xl mx-auto space-y-6">
    <div class="space-y-1.5">
        <div class="flex items-center space-x-2 text-xs theme-text-muted font-mono">
            <a href="{{ route('invoices.show', $invoice) }}" class="hover:text-[#9A4E1C] transition-colors">{{ $invoice->invoice_number }}</a>
            <span>&rarr;</span>
            <span class="text-[#9A4E1C]">{{ __('Gateway Sandbox') }}</span>
        </div>
        <h1 class="font-display text-2xl sm:text-3xl font-normal tracking-[-0.02em] theme-heading">
            {{ $isMidtrans ? __('Midtrans Snap Sandbox (IDR)') : __('Stripe Checkout Sandbox (:curr)', ['curr' => $transaction->settlement_currency]) }}
        </h1>
        <p class="text-xs sm:text-sm theme-text-secondary">
            {{ __('Local gateway sandbox simulator. Authorizing sends a cryptographically signed callback through the settlement pipeline.') }}
        </p>
    </div>

    <x-card class="space-y-5">
        <div class="p-4 rounded-xl bg-[#141413] text-[#F3F1EC] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <span class="text-[11px] text-[#B5B0A6] font-mono block">{{ __('Transaction Reference') }}</span>
                <span class="font-mono text-sm font-medium">{{ $transaction->transaction_reference }}</span>
                <span class="block text-[11px] text-[#8E897F] mt-0.5">{{ __('Invoice :num', ['num' => $invoice->invoice_number]) }}</span>
            </div>
            <div class="sm:text-right">
                <span class="text-[11px] text-[#B5B0A6] block">{{ __('Settlement Amount') }}</span>
                <span class="font-display text-2xl text-[#D4914A] tabular-nums">
                    {{ number_format((float) $transaction->settlement_amount, $decimals) }} {{ $transaction->settlement_currency }}
                </span>
            </div>
        </div>

        <form action="{{ route('payments.sandbox.complete', $transaction) }}" method="POST" class="space-y-4 text-xs">
            @csrf

            <div class="space-y-1.5">
                <label for="sandbox-method" class="text-xs theme-text-secondary font-medium block">{{ __('Simulated Payment Channel') }}</label>
                <select id="sandbox-method" name="payment_method_type" class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono focus:border-[#9A4E1C] focus:outline-none">
                    @if($isMidtrans)
                        <option value="bca_va">BCA Virtual Account (4210-8810-9920)</option>
                        <option value="qris">QRIS Instant Settlement</option>
                        <option value="echannel">Mandiri Bill Payment</option>
                        <option value="bni_va">BNI Virtual Account</option>
                    @else
                        <option value="card">Visa Corporate Card (•••• 4242)</option>
                        <option value="sepa_debit">SEPA / Euro Corporate Transfer</option>
                    @endif
                </select>
            </div>

            <div class="p-3.5 rounded-lg theme-card-elevated border theme-border text-[11px] theme-text-secondary space-y-1 font-mono">
                <div>{{ __('Verification:') }} {{ $isMidtrans ? 'SHA-512 (order_id + status_code + gross_amount + server_key)' : 'HMAC-SHA256 Stripe-Signature' }}</div>
                <div>{{ __('Post-Settlement Action:') }} {{ $invoice->freight_quote_id ? __('Mark invoice PAID and provision BOOKED shipment automatically.') : __('Mark invoice PAID and confirm shipment booking.') }}</div>
            </div>

            <div class="pt-3 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
                <button type="submit" name="outcome" value="fail" class="min-h-[44px] px-5 py-2.5 rounded-lg bg-[#FAF0F0] hover:bg-[#9E3B3B] text-[#9E3B3B] hover:text-white border border-[#9E3B3B]/25 font-medium text-xs transition-colors cursor-pointer">
                    {{ __('Simulate Declined Payment') }}
                </button>
                <button type="submit" name="outcome" value="succeed" class="min-h-[44px] px-6 py-2.5 rounded-full bg-[#3D6B52] hover:bg-[#141413] text-white font-medium text-xs transition-colors cursor-pointer">
                    {{ __('Authorize & Settle Payment') }}
                </button>
            </div>
        </form>
    </x-card>

    <div class="hidden theme-card-elevated" aria-hidden="true"></div>
</div>
@endsection
