@extends('layouts.guest')
@section('has-locale-switcher', '1')
@section('auth-shell', '1')

@section('content')
<div class="w-full max-w-[28rem] space-y-7">
    <div class="space-y-2">
        <h1 class="font-display text-3xl sm:text-4xl font-normal tracking-[-0.02em] text-[#141413] leading-[1.12]">
            {{ __('Create Shipper Account') }}
        </h1>
        <p class="text-sm text-[#4A4843] leading-relaxed">
            {{ __('Track sea, air, and road spice consignments with multi-currency visibility.') }}
        </p>
    </div>

    @if($errors->any())
        <div role="alert" class="p-3.5 rounded-lg bg-[#FEF2F2] border border-[#DC2626]/25 text-[#991B1B] text-xs font-medium flex items-start gap-2.5">
            <svg class="w-4 h-4 shrink-0 mt-0.5 text-[#DC2626]" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008M10.29 3.86l-8.48 14.7A1.5 1.5 0 003.11 21h17.78a1.5 1.5 0 001.3-2.44l-8.48-14.7a1.5 1.5 0 00-2.6 0z"/>
            </svg>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <form action="{{ route('register') }}" method="POST" class="space-y-4">
        @csrf

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
            <div class="space-y-1.5">
                <label for="name" class="block text-xs font-medium text-[#141413]">{{ __('Full Name') }}</label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    autocomplete="name"
                    value="{{ old('name') }}"
                    required
                    autofocus
                    placeholder="Budi Santoso"
                    class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg bg-white border border-[#141413]/15 text-[#141413] placeholder-[#6B6760] text-sm focus:outline-none focus:border-[#9A4E1C] transition-colors"
                >
            </div>

            <div class="space-y-1.5">
                <label for="email" class="block text-xs font-medium text-[#141413]">{{ __('Work Email') }}</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    autocomplete="email"
                    value="{{ old('email') }}"
                    required
                    placeholder="name@company.com"
                    class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg bg-white border border-[#141413]/15 text-[#141413] placeholder-[#6B6760] text-sm focus:outline-none focus:border-[#9A4E1C] transition-colors"
                >
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
            <div class="space-y-1.5">
                <label for="company_name" class="block text-xs font-medium text-[#141413]">{{ __('Company Name') }}</label>
                <input
                    type="text"
                    id="company_name"
                    name="company_name"
                    autocomplete="organization"
                    value="{{ old('company_name') }}"
                    placeholder="Nusantara Spice Export"
                    class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg bg-white border border-[#141413]/15 text-[#141413] placeholder-[#6B6760] text-sm focus:outline-none focus:border-[#9A4E1C] transition-colors"
                >
            </div>

            <div class="space-y-1.5">
                <label for="phone" class="block text-xs font-medium text-[#141413]">{{ __('Phone Number') }}</label>
                <input
                    type="text"
                    id="phone"
                    name="phone"
                    autocomplete="tel"
                    value="{{ old('phone') }}"
                    placeholder="+62-21-555-0199"
                    class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg bg-white border border-[#141413]/15 text-[#141413] placeholder-[#6B6760] text-sm focus:outline-none focus:border-[#9A4E1C] transition-colors"
                >
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
            <div class="space-y-1.5">
                <label for="country_code" class="block text-xs font-medium text-[#141413]">{{ __('Country Code (Optional)') }}</label>
                <input
                    type="text"
                    id="country_code"
                    name="country_code"
                    maxlength="2"
                    value="{{ old('country_code') }}"
                    placeholder="ID"
                    class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg bg-white border border-[#141413]/15 text-[#141413] placeholder-[#6B6760] text-sm font-mono uppercase focus:outline-none focus:border-[#9A4E1C] transition-colors"
                >
            </div>

            <div class="space-y-1.5">
                <label for="tax_id" class="block text-xs font-medium text-[#141413]">{{ __('Tax ID / NPWP / EORI (Optional)') }}</label>
                <input
                    type="text"
                    id="tax_id"
                    name="tax_id"
                    value="{{ old('tax_id') }}"
                    placeholder="NPWP / EORI / EIN"
                    class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg bg-white border border-[#141413]/15 text-[#141413] placeholder-[#6B6760] text-sm font-mono focus:outline-none focus:border-[#9A4E1C] transition-colors"
                >
            </div>
        </div>

        <p class="text-[11px] text-[#4A4843] leading-relaxed bg-[#FAF8F4] border border-[#141413]/10 rounded-lg px-3.5 py-2.5">
            {{ __('Self-registered accounts start as Standard Shipper Accounts. You can submit freight quote requests immediately and apply for Verified Trade status inside the portal.') }}
        </p>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
            <div class="space-y-1.5">
                <label for="password" class="block text-xs font-medium text-[#141413]">{{ __('Password') }}</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    autocomplete="new-password"
                    required
                    placeholder="{{ __('Min 8 characters') }}"
                    class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg bg-white border border-[#141413]/15 text-[#141413] placeholder-[#6B6760] text-sm focus:outline-none focus:border-[#9A4E1C] transition-colors"
                >
            </div>

            <div class="space-y-1.5">
                <label for="password_confirmation" class="block text-xs font-medium text-[#141413]">{{ __('Confirm Password') }}</label>
                <input
                    type="password"
                    id="password_confirmation"
                    name="password_confirmation"
                    autocomplete="new-password"
                    required
                    placeholder="{{ __('Repeat password') }}"
                    class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg bg-white border border-[#141413]/15 text-[#141413] placeholder-[#6B6760] text-sm focus:outline-none focus:border-[#9A4E1C] transition-colors"
                >
            </div>
        </div>

        <button
            type="submit"
            class="w-full min-h-[44px] py-3 px-5 rounded-full bg-[#141413] hover:bg-[#9A4E1C] active:scale-[0.99] text-[#F3F1EC] font-medium text-sm transition-colors flex items-center justify-center cursor-pointer"
        >
            {{ __('Complete Registration') }}
        </button>
    </form>

    <div class="pt-5 border-t border-[#141413]/12 text-xs text-[#4A4843]">
        {{ __('Already have an active account?') }}
        <a href="{{ route('login') }}" class="text-[#9A4E1C] hover:text-[#141413] underline underline-offset-4 decoration-[#9A4E1C]/40 font-medium ml-1 transition-colors">
            {{ __('Sign In') }}
        </a>
    </div>
</div>
@endsection
