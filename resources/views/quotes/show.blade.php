@extends('layouts.app')

@section('content')
@php
    $decimals = strtoupper($quote->currency_code) === 'IDR' ? 0 : 2;
    $statusBadge = match($quote->status) {
        'APPROVED', 'CONVERTED' => 'bg-[#EEF4F0] text-[#3D6B52] border-[#3D6B52]/20',
        'SUBMITTED' => 'bg-[#FBF4EC] text-[#9A4E1C] border-[#B06A2B]/25',
        'REJECTED' => 'bg-[#FAF0F0] text-[#9E3B3B] border-[#9E3B3B]/25',
        default => 'bg-[#FAF8F4] text-[#4A4843] border-[#141413]/14',
    };
@endphp
<div class="px-4 sm:px-6 lg:px-8 py-8 space-y-6 max-w-6xl mx-auto">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b theme-border">
        <div>
            <div class="flex items-center space-x-2 text-xs theme-text-muted font-mono mb-1.5">
                <a href="{{ route('quotes.index') }}" class="hover:text-[#9A4E1C] transition-colors">{{ __('Freight Quotations') }}</a>
                <span>&rarr;</span>
                <span class="text-[#9A4E1C]">{{ $quote->quote_number }}</span>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="font-display text-2xl sm:text-3xl font-normal tracking-[-0.02em] theme-heading">
                    {{ $quote->quote_number }}
                </h1>
                <x-mode-badge :mode="$quote->transport_mode" size="sm" />
                <span class="px-3 py-1 rounded-full text-xs font-mono font-medium uppercase border {{ $statusBadge }}">
                    {{ $quote->status }}
                </span>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            @if($quote->invoice)
                <a href="{{ route('invoices.show', $quote->invoice) }}" class="min-h-[44px] px-5 py-2.5 rounded-full bg-[#141413] hover:bg-[#9A4E1C] text-[#F3F1EC] font-medium text-xs inline-flex items-center transition-colors">
                    {{ __('View Invoice :number', ['number' => $quote->invoice->invoice_number]) }}
                </a>
            @endif
            @if($quote->shipment)
                <a href="{{ route('shipments.show', $quote->shipment) }}" class="min-h-[44px] px-4 py-2.5 rounded-lg bg-[#EEF4F0] text-[#3D6B52] border border-[#3D6B52]/20 font-mono font-medium text-xs inline-flex items-center transition-colors">
                    {{ $quote->shipment->tracking_number }}
                </a>
            @endif
        </div>
    </div>

    @if($errors->any())
        <div role="alert" class="p-4 rounded-xl bg-[#FAF0F0] border border-[#9E3B3B]/25 text-[#9E3B3B] text-xs space-y-1">
            <ul class="list-disc list-inside">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Left Column: Cargo, Corridor & Tariff -->
        <div class="lg:col-span-7 space-y-6">
            <x-card :title="__('Consignment & Corridor')" class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div class="p-3.5 rounded-lg theme-card-elevated border theme-border">
                        <span class="text-[11px] theme-text-muted block">{{ __('Origin Hub') }}</span>
                        <span class="font-medium theme-heading block mt-0.5">{{ $quote->originLocation?->short_name }}</span>
                        <span class="font-mono text-[11px] text-[#9A4E1C]">{{ $quote->originLocation?->display_code }} ({{ $quote->originLocation?->country_code }})</span>
                    </div>
                    <div class="p-3.5 rounded-lg theme-card-elevated border theme-border">
                        <span class="text-[11px] theme-text-muted block">{{ __('Destination Hub') }}</span>
                        <span class="font-medium theme-heading block mt-0.5">{{ $quote->destinationLocation?->short_name }}</span>
                        <span class="font-mono text-[11px] text-[#9A4E1C]">{{ $quote->destinationLocation?->display_code }} ({{ $quote->destinationLocation?->country_code }})</span>
                    </div>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs font-mono">
                    <div class="p-3 rounded-lg theme-card-elevated border theme-border">
                        <span class="font-sans text-[11px] theme-text-muted block">{{ __('Service / Incoterms') }}</span>
                        <span class="theme-heading font-medium block mt-0.5">{{ $quote->cargo_type }} / {{ $quote->incoterms }}</span>
                    </div>
                    <div class="p-3 rounded-lg theme-card-elevated border theme-border">
                        <span class="font-sans text-[11px] theme-text-muted block">{{ __('Weight / Volume') }}</span>
                        <span class="theme-heading font-medium tabular-nums block mt-0.5">{{ number_format((float) $quote->total_weight_kg, 0) }} kg / {{ number_format((float) $quote->total_volume_cbm, 1) }} cbm</span>
                    </div>
                    <div class="p-3 rounded-lg theme-card-elevated border theme-border">
                        <span class="font-sans text-[11px] theme-text-muted block">{{ __('Desired Departure') }}</span>
                        <span class="theme-heading font-medium block mt-0.5">{{ $quote->desired_departure_date?->format('d M Y') }}</span>
                    </div>
                    <div class="p-3 rounded-lg theme-card-elevated border theme-border">
                        <span class="font-sans text-[11px] theme-text-muted block">{{ __('Est. Transit') }}</span>
                        <span class="theme-heading font-medium block mt-0.5">{{ __(':days days', ['days' => $quote->estimated_transit_days]) }}</span>
                    </div>
                </div>

                <div class="p-4 rounded-lg bg-[#FAF8F4] border border-[#141413]/10 text-xs space-y-1">
                    <span class="font-medium theme-heading block">{{ $quote->commodity_description }}</span>
                    <span class="font-mono text-[11px] theme-text-secondary block">
                        {{ __('HS Code:') }} {{ $quote->hs_code ?? '-' }} &bull; {{ __('Packaging:') }} {{ $quote->packaging ?? '-' }} &bull; {{ __('Qty:') }} {{ $quote->quantity }} &bull; {{ $quote->is_hazardous ? __('DG / Essential Oil Handling') : __('Non-Hazardous') }}
                    </span>
                    @if($quote->customer_notes)
                        <p class="theme-text-secondary pt-1">{{ __('Customer Notes:') }} {{ $quote->customer_notes }}</p>
                    @endif
                </div>
            </x-card>

            <x-card :title="__('Tariff Breakdown')" class="space-y-4">
                <dl class="space-y-2.5 text-xs font-mono">
                    <div class="flex justify-between py-1.5 border-b theme-border">
                        <dt class="font-sans theme-text-secondary">{{ __('Base Multimodal Freight') }}</dt>
                        <dd class="theme-heading tabular-nums">{{ number_format((float) $quote->base_freight_amount, $decimals) }} {{ $quote->currency_code }}</dd>
                    </div>
                    <div class="flex justify-between py-1.5 border-b theme-border">
                        <dt class="font-sans theme-text-secondary">{{ __('Cargo Transit Insurance') }}</dt>
                        <dd class="theme-heading tabular-nums">{{ number_format((float) $quote->insurance_amount, $decimals) }} {{ $quote->currency_code }}</dd>
                    </div>
                    <div class="flex justify-between py-1.5 border-b theme-border">
                        <dt class="font-sans theme-text-secondary">{{ __('Export Customs & Phytosanitary Handling') }}</dt>
                        <dd class="theme-heading tabular-nums">{{ number_format((float) $quote->customs_handling_amount, $decimals) }} {{ $quote->currency_code }}</dd>
                    </div>
                    @if((float) $quote->hazmat_surcharge_amount > 0)
                        <div class="flex justify-between py-1.5 border-b theme-border">
                            <dt class="font-sans theme-text-secondary">{{ __('Essential Oil / DG Surcharge') }}</dt>
                            <dd class="theme-heading tabular-nums">{{ number_format((float) $quote->hazmat_surcharge_amount, $decimals) }} {{ $quote->currency_code }}</dd>
                        </div>
                    @endif
                    @if((float) $quote->discount_amount > 0)
                        <div class="flex justify-between py-1.5 border-b theme-border text-[#3D6B52]">
                            <dt class="font-sans">{{ __('Corporate Tariff Adjustment') }}</dt>
                            <dd class="tabular-nums">-{{ number_format((float) $quote->discount_amount, $decimals) }} {{ $quote->currency_code }}</dd>
                        </div>
                    @endif
                    <div class="flex justify-between pt-2 text-sm font-medium">
                        <dt class="font-sans theme-heading">{{ __('Total Quoted Freight') }}</dt>
                        <dd class="text-[#9A4E1C] tabular-nums">{{ number_format((float) $quote->total_amount, $decimals) }} {{ $quote->currency_code }}</dd>
                    </div>
                </dl>

                @if(!empty($quote->tariff_breakdown['chargeable_basis']))
                    <div class="p-3 rounded-lg theme-card-elevated border theme-border text-[11px] font-mono theme-text-muted">
                        {{ $quote->tariff_breakdown['chargeable_basis'] }} ({{ number_format((float) $quote->distance_km, 0) }} km)
                    </div>
                @endif
            </x-card>
        </div>

        <!-- Right Column: Customer Trade Tier & Operator Review / Actions -->
        <div class="lg:col-span-5 space-y-6">
            <x-card :title="__('Shipper Trade Profile')" class="space-y-3 text-xs">
                <div class="flex items-center justify-between">
                    <span class="font-medium theme-heading">{{ $quote->customer?->company_name ?? $quote->customer?->name }}</span>
                    @php
                        $tier = $quote->customer?->trade_account_status ?? 'STANDARD';
                    @endphp
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-mono border {{ $tier === 'VERIFIED' ? 'bg-[#EEF4F0] text-[#3D6B52] border-[#3D6B52]/20' : 'bg-[#FBF4EC] text-[#9A4E1C] border-[#B06A2B]/25' }}">
                        {{ $tier }}
                    </span>
                </div>
                <div class="font-mono text-[11px] theme-text-secondary space-y-1">
                    <div>{{ $quote->customer?->email }}</div>
                    <div>{{ __('Tax ID:') }} {{ $quote->customer?->tax_id ?? __('Standard self-registered account') }}</div>
                </div>
            </x-card>

            @if($quote->status === 'SUBMITTED' && in_array(auth()->user()->role, ['admin', 'operator']))
                <x-card :title="__('Approve & Issue Commercial Invoice')" class="space-y-4">
                    <form action="{{ route('quotes.approve', $quote) }}" method="POST" class="space-y-4 text-xs">
                        @csrf
                        <div class="space-y-1.5">
                            <label for="approve-carrier" class="text-xs theme-text-secondary font-medium block">{{ __('Assign :mode Carrier', ['mode' => $quote->transport_mode]) }}</label>
                            <select id="approve-carrier" name="carrier_id" required class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg theme-input border theme-border focus:border-[#9A4E1C] focus:outline-none">
                                @foreach($modeCarriers as $carrier)
                                    <option value="{{ $carrier->id }}">{{ $carrier->name }} ({{ $carrier->code }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div class="space-y-1.5">
                                <label for="approve-incoterms" class="text-xs theme-text-secondary font-medium block">{{ __('Confirmed Incoterms') }}</label>
                                <select id="approve-incoterms" name="incoterms" required class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono focus:border-[#9A4E1C] focus:outline-none">
                                    @foreach(['FOB', 'CIF', 'EXW', 'DDP', 'CFR'] as $term)
                                        <option value="{{ $term }}" {{ $quote->incoterms === $term ? 'selected' : '' }}>{{ $term }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="space-y-1.5">
                                <label for="approve-discount" class="text-xs theme-text-secondary font-medium block">{{ __('Discount (:curr)', ['curr' => $quote->currency_code]) }}</label>
                                <input id="approve-discount" type="number" step="0.01" min="0" name="discount_amount" value="0" class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono tabular-nums focus:border-[#9A4E1C] focus:outline-none">
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <label for="approve-notes" class="text-xs theme-text-secondary font-medium block">{{ __('Operator Commercial Notes') }}</label>
                            <textarea id="approve-notes" name="operator_notes" rows="2" placeholder="{{ __('Vessel / flight allocation notes...') }}" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border focus:border-[#9A4E1C] focus:outline-none"></textarea>
                        </div>

                        <button type="submit" class="w-full min-h-[44px] py-2.5 rounded-full bg-[#141413] hover:bg-[#3D6B52] text-[#F3F1EC] font-medium text-xs transition-colors cursor-pointer">
                            {{ __('Approve Quote & Issue Invoice') }}
                        </button>
                    </form>

                    <form action="{{ route('quotes.reject', $quote) }}" method="POST" class="pt-4 border-t theme-border space-y-3 text-xs">
                        @csrf
                        <div class="space-y-1.5">
                            <label for="reject-reason" class="text-xs text-[#9E3B3B] font-medium block">{{ __('Decline Quote Reason') }}</label>
                            <input id="reject-reason" type="text" name="rejection_reason" required placeholder="{{ __('e.g. Embargoed lane or missing phytosanitary permit') }}" class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg theme-input border theme-border focus:border-[#9E3B3B] focus:outline-none">
                        </div>
                        <button type="submit" class="w-full min-h-[44px] py-2 rounded-lg bg-[#FAF0F0] hover:bg-[#9E3B3B] text-[#9E3B3B] hover:text-white border border-[#9E3B3B]/25 font-medium text-xs transition-colors cursor-pointer">
                            {{ __('Decline Quote') }}
                        </button>
                    </form>
                </x-card>
            @endif

            @if($quote->status === 'SUBMITTED' && auth()->user()->isCustomer() && (int) $quote->customer_id === (int) auth()->id())
                <x-card class="space-y-3 text-xs">
                    <p class="theme-text-secondary">{{ __('Your quote is awaiting operator review. Once approved, a Commercial Invoice will be issued for Stripe or Midtrans payment.') }}</p>
                    <form action="{{ route('quotes.cancel', $quote) }}" method="POST">
                        @csrf
                        <button type="submit" class="w-full min-h-[44px] py-2 rounded-lg theme-card-elevated hover:bg-[#FAF0F0] text-[#9E3B3B] border border-[#9E3B3B]/25 font-medium text-xs transition-colors cursor-pointer">
                            {{ __('Cancel Quote Request') }}
                        </button>
                    </form>
                </x-card>
            @endif

            @if($quote->rejection_reason)
                <x-card class="space-y-2 text-xs bg-[#FAF0F0] border-[#9E3B3B]/25">
                    <span class="font-medium text-[#9E3B3B] block">{{ __('Decline Reason') }}</span>
                    <p class="theme-text-primary">{{ $quote->rejection_reason }}</p>
                </x-card>
            @endif
        </div>
    </div>
</div>
@endsection
