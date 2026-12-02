@extends('layouts.app')

@section('content')
<div class="px-4 sm:px-6 lg:px-8 py-8 space-y-6 max-w-3xl mx-auto">
    <div class="space-y-1.5">
        <div class="flex items-center space-x-2 text-xs theme-text-muted font-mono">
            <a href="{{ route('admin.users.index') }}" class="hover:text-[#9A4E1C] transition-colors">{{ __('Users') }}</a>
            <span>&rarr;</span>
            <span class="text-[#9A4E1C]">{{ __('Edit User') }}</span>
        </div>
        <h1 class="font-display text-2xl sm:text-3xl font-normal tracking-[-0.02em] theme-heading">
            {{ __('Edit User: :name', ['name' => $user->name]) }}
        </h1>
        <p class="text-xs sm:text-sm theme-text-secondary">
            {{ __('Update account details, role permissions, or reset access password.') }}
        </p>
    </div>

    @if($errors->any())
        <div class="p-4 rounded-xl bg-[#FAF0F0] border border-[#9E3B3B]/25 text-[#9E3B3B] text-xs space-y-1">
            <div class="font-medium">{{ __('Please correct the following:') }}</div>
            <ul class="list-disc list-inside">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <x-card>
        <form action="{{ route('admin.users.update', $user) }}" method="POST" class="space-y-5 text-xs">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label for="edit-user-name" class="text-xs theme-text-secondary font-medium block">{{ __('Full Name') }} <span class="text-[#9A4E1C]">*</span></label>
                    <input id="edit-user-name" type="text" name="name" value="{{ old('name', $user->name) }}" required class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
                </div>
                <div class="space-y-1.5">
                    <label for="edit-user-email" class="text-xs theme-text-secondary font-medium block">{{ __('Email Address') }} <span class="text-[#9A4E1C]">*</span></label>
                    <input id="edit-user-email" type="email" name="email" value="{{ old('email', $user->email) }}" required class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="space-y-1.5">
                    <label for="edit-user-role" class="text-xs theme-text-secondary font-medium block">{{ __('Role') }} <span class="text-[#9A4E1C]">*</span></label>
                    <select id="edit-user-role" name="role" required class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
                        <option value="customer" {{ old('role', $user->role) === 'customer' ? 'selected' : '' }}>{{ __('Customer (Shipper)') }}</option>
                        <option value="operator" {{ old('role', $user->role) === 'operator' ? 'selected' : '' }}>{{ __('Operator (Port Operations)') }}</option>
                        <option value="admin" {{ old('role', $user->role) === 'admin' ? 'selected' : '' }}>{{ __('Admin (System Director)') }}</option>
                    </select>
                </div>
                <div class="space-y-1.5">
                    <label for="edit-user-company" class="text-xs theme-text-secondary font-medium block">{{ __('Company Name') }}</label>
                    <input id="edit-user-company" type="text" name="company_name" value="{{ old('company_name', $user->company_name) }}" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
                </div>
                <div class="space-y-1.5">
                    <label for="edit-user-phone" class="text-xs theme-text-secondary font-medium block">{{ __('Phone Number') }}</label>
                    <input id="edit-user-phone" type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="space-y-1.5">
                    <label for="edit-user-tax" class="text-xs theme-text-secondary font-medium block">{{ __('Tax ID / NPWP / EORI') }}</label>
                    <input id="edit-user-tax" type="text" name="tax_id" value="{{ old('tax_id', $user->tax_id) }}" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
                </div>
                <div class="space-y-1.5">
                    <label for="edit-user-country" class="text-xs theme-text-secondary font-medium block">{{ __('Country Code (ISO-2)') }}</label>
                    <input id="edit-user-country" type="text" name="country_code" maxlength="2" value="{{ old('country_code', $user->country_code) }}" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono uppercase focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
                </div>
                <div class="space-y-1.5">
                    <label for="edit-user-business" class="text-xs theme-text-secondary font-medium block">{{ __('Business Type') }}</label>
                    <input id="edit-user-business" type="text" name="business_type" value="{{ old('business_type', $user->business_type) }}" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="space-y-1.5">
                    <label for="edit-user-currency" class="text-xs theme-text-secondary font-medium block">{{ __('Preferred Currency') }}</label>
                    <select id="edit-user-currency" name="preferred_currency" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
                        @foreach(['USD', 'EUR', 'IDR', 'SGD', 'INR', 'GBP'] as $curr)
                            <option value="{{ $curr }}" {{ old('preferred_currency', $user->preferred_currency) === $curr ? 'selected' : '' }}>{{ $curr }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="space-y-1.5">
                    <label for="edit-user-trade-status" class="text-xs theme-text-secondary font-medium block">{{ __('Trade Account Status') }}</label>
                    <select id="edit-user-trade-status" name="trade_account_status" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
                        <option value="VERIFIED" {{ old('trade_account_status', $user->trade_account_status) === 'VERIFIED' ? 'selected' : '' }}>{{ __('Verified Trade Account') }}</option>
                        <option value="PENDING_VERIFICATION" {{ old('trade_account_status', $user->trade_account_status) === 'PENDING_VERIFICATION' ? 'selected' : '' }}>{{ __('Pending KYB') }}</option>
                        <option value="STANDARD" {{ old('trade_account_status', $user->trade_account_status) === 'STANDARD' ? 'selected' : '' }}>{{ __('Standard') }}</option>
                    </select>
                </div>
                <div class="space-y-1.5 flex flex-col justify-end">
                    <label class="flex items-center space-x-2 theme-text-primary cursor-pointer pb-2.5">
                        <input type="checkbox" name="is_active" value="1" {{ old('is_active', $user->is_active) ? 'checked' : '' }} class="rounded theme-input border theme-border accent-[#141413]">
                        <span>{{ __('Account is active & enabled') }}</span>
                    </label>
                </div>
            </div>

            <div class="space-y-1.5">
                <label for="edit-user-verification-notes" class="text-xs theme-text-secondary font-medium block">{{ __('Verification Notes') }}</label>
                <input id="edit-user-verification-notes" type="text" name="verification_notes" value="{{ old('verification_notes', $user->verification_notes) }}" placeholder="{{ __('KYB review note...') }}" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t theme-border">
                <div class="space-y-1.5">
                    <label for="edit-user-password" class="text-xs theme-text-secondary font-medium block">{{ __('New Password (leave blank to keep current)') }}</label>
                    <input id="edit-user-password" type="password" name="password" placeholder="••••••••" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
                </div>
                <div class="space-y-1.5">
                    <label for="edit-user-password-confirm" class="text-xs theme-text-secondary font-medium block">{{ __('Confirm New Password') }}</label>
                    <input id="edit-user-password-confirm" type="password" name="password_confirmation" placeholder="••••••••" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
                </div>
            </div>

            <div class="pt-4 border-t theme-border flex items-center justify-between">
                <a href="{{ route('admin.users.index') }}" class="theme-text-secondary hover:theme-heading transition-colors">{{ __('Cancel') }}</a>
                <button type="submit" class="px-6 py-2.5 rounded-full bg-[#141413] hover:bg-[#9A4E1C] text-[#F3F1EC] font-medium text-xs transition-colors cursor-pointer">
                    {{ __('Update User Account') }}
                </button>
            </div>
        </form>
    </x-card>

    <div class="hidden theme-card-elevated" aria-hidden="true"></div>
</div>
@endsection
