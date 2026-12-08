@extends('layouts.app')

@section('content')
<div class="px-4 sm:px-6 lg:px-8 py-8 space-y-6 max-w-4xl mx-auto">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl sm:text-3xl font-normal tracking-[-0.02em] theme-heading">
                {{ __('B2B Trade Account & Verification') }}
            </h1>
            <p class="text-xs sm:text-sm theme-text-secondary mt-1">
                {{ __('Manage your corporate shipper details, tax registration, and export verification status.') }}
            </p>
        </div>

        @php
            $status = $user->trade_account_status ?? 'STANDARD';
            $badge = match($status) {
                'VERIFIED' => ['class' => 'bg-[#EEF4F0] text-[#3D6B52] border-[#3D6B52]/20', 'dot' => 'bg-[#3D6B52]', 'label' => __('Verified Trade Account')],
                'PENDING_VERIFICATION' => ['class' => 'bg-[#FBF4EC] text-[#9A4E1C] border-[#B06A2B]/25', 'dot' => 'bg-[#B06A2B]', 'label' => __('Pending KYB Review')],
                default => ['class' => 'bg-[#FAF8F4] text-[#4A4843] border-[#141413]/14', 'dot' => 'bg-[#8E897F]', 'label' => __('Standard Shipper Account')],
            };
        @endphp
        <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-mono font-medium border self-start sm:self-auto {{ $badge['class'] }}">
            <span class="w-2 h-2 rounded-full {{ $badge['dot'] }}"></span>
            {{ $badge['label'] }}
        </span>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <x-card class="space-y-1">
            <span class="text-[11px] theme-text-muted font-medium block">{{ __('Account Tier') }}</span>
            <span class="font-display text-lg theme-heading block">{{ $badge['label'] }}</span>
            <p class="text-xs theme-text-secondary">
                @if($status === 'VERIFIED')
                    {{ __('Corporate commercial invoicing and priority export clearance enabled.') }}
                @elseif($status === 'PENDING_VERIFICATION')
                    {{ __('Your company registration and tax ID are under administrator review.') }}
                @else
                    {{ __('Complete company and tax registration below to request Verified Trade status.') }}
                @endif
            </p>
        </x-card>

        <x-card class="space-y-1">
            <span class="text-[11px] theme-text-muted font-medium block">{{ __('Registered Tax ID') }}</span>
            <span class="font-mono text-sm font-medium theme-heading block">{{ $user->tax_id ?? __('Not provided') }}</span>
            <span class="text-xs theme-text-secondary block">
                {{ $user->country_code ? __('Jurisdiction: :code', ['code' => $user->country_code]) : __('Country code pending') }}
            </span>
        </x-card>

        <x-card class="space-y-1">
            <span class="text-[11px] theme-text-muted font-medium block">{{ __('Verification Record') }}</span>
            <span class="font-mono text-sm font-medium theme-heading block">
                {{ $user->verified_at ? $user->verified_at->format('d M Y') : __('Unverified') }}
            </span>
            <span class="text-xs theme-text-secondary block">
                {{ $user->verifier ? __('Reviewed by :name', ['name' => $user->verifier->name]) : ($user->verification_notes ?? __('Standard self-service tier')) }}
            </span>
        </x-card>
    </div>

    @if($errors->any())
        <div role="alert" class="p-4 rounded-xl bg-[#FAF0F0] border border-[#9E3B3B]/25 text-[#9E3B3B] text-xs space-y-1">
            <div class="font-medium">{{ __('Please correct the following errors:') }}</div>
            <ul class="list-disc list-inside">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <x-card :title="__('Corporate Trade Profile')" :subtitle="__('Used on Commercial Invoices, Bills of Lading, and Export Clearance')">
        <form action="{{ route('account.trade-profile.update') }}" method="POST" class="space-y-5 text-xs">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label for="trade-company-name" class="text-xs theme-text-secondary font-medium block">{{ __('Legal Company Name') }}</label>
                    <input id="trade-company-name" type="text" name="company_name" value="{{ old('company_name', $user->company_name) }}" placeholder="PT Nusantara Global Logistik" class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg theme-input border theme-border focus:border-[#9A4E1C] focus:outline-none">
                </div>
                <div class="space-y-1.5">
                    <label for="trade-business-type" class="text-xs theme-text-secondary font-medium block">{{ __('Business Category') }}</label>
                    <select id="trade-business-type" name="business_type" class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg theme-input border theme-border focus:border-[#9A4E1C] focus:outline-none">
                        <option value="">{{ __('Select category') }}</option>
                        @foreach(['Manufacturer / Exporter', 'Wholesale Importer', '3PL / Freight Buyer', 'Cold-Chain Distributor', 'Trading House', 'Spice Exporter'] as $cat)
                            <option value="{{ $cat }}" {{ old('business_type', $user->business_type) === $cat ? 'selected' : '' }}>{{ __($cat) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="space-y-1.5">
                    <label for="trade-tax-id" class="text-xs theme-text-secondary font-medium block">{{ __('Tax ID / NPWP / EORI / EIN') }}</label>
                    <input id="trade-tax-id" type="text" name="tax_id" value="{{ old('tax_id', $user->tax_id) }}" placeholder="ID-NPWP-02.415.678.9" class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono focus:border-[#9A4E1C] focus:outline-none">
                </div>
                <div class="space-y-1.5">
                    <label for="trade-country" class="text-xs theme-text-secondary font-medium block">{{ __('Country Code (ISO-2)') }}</label>
                    <input id="trade-country" type="text" name="country_code" maxlength="2" value="{{ old('country_code', $user->country_code) }}" placeholder="ID" class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono uppercase focus:border-[#9A4E1C] focus:outline-none">
                </div>
                <div class="space-y-1.5">
                    <label for="trade-currency" class="text-xs theme-text-secondary font-medium block">{{ __('Settlement Currency') }}</label>
                    <select id="trade-currency" name="preferred_currency" class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono focus:border-[#9A4E1C] focus:outline-none">
                        @foreach(['USD', 'EUR', 'IDR', 'SGD', 'INR', 'GBP'] as $curr)
                            <option value="{{ $curr }}" {{ old('preferred_currency', $user->preferred_currency) === $curr ? 'selected' : '' }}>{{ $curr }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label for="trade-phone" class="text-xs theme-text-secondary font-medium block">{{ __('Corporate Phone') }}</label>
                    <input id="trade-phone" type="text" name="phone" value="{{ old('phone', $user->phone) }}" placeholder="+62-21-555-4321" class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono focus:border-[#9A4E1C] focus:outline-none">
                </div>
                <div class="space-y-1.5">
                    <span class="text-xs theme-text-secondary font-medium block">{{ __('Account Email') }}</span>
                    <div class="min-h-[44px] px-3.5 py-2.5 rounded-lg theme-card-elevated border theme-border font-mono theme-text-secondary flex items-center">
                        {{ $user->email }}
                    </div>
                </div>
            </div>

            <div class="pt-4 border-t theme-border flex flex-wrap items-center justify-between gap-3">
                <button type="submit" class="min-h-[44px] px-5 py-2.5 rounded-lg theme-card-elevated hover:bg-[#EAE6DD] theme-heading border theme-border font-medium text-xs transition-colors cursor-pointer">
                    {{ __('Save Profile') }}
                </button>

                @if($status === 'STANDARD')
                    <button type="submit" name="submit_verification" value="1" class="min-h-[44px] px-6 py-2.5 rounded-full bg-[#141413] hover:bg-[#9A4E1C] text-[#F3F1EC] font-medium text-xs transition-colors cursor-pointer">
                        {{ __('Submit for Trade Verification') }}
                    </button>
                @endif
            </div>
        </form>
    </x-card>

    <div class="hidden theme-card-elevated" aria-hidden="true"></div>
</div>
@endsection
