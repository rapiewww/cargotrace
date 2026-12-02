@extends('layouts.app')

@section('content')
<div class="px-4 sm:px-6 lg:px-8 py-8 space-y-6 max-w-[1600px] mx-auto">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="font-display text-2xl sm:text-3xl font-normal tracking-[-0.02em] theme-heading">
                    {{ __('User & Role Management') }}
                </h1>
                <span class="text-xs px-2.5 py-0.5 rounded-full bg-[#FAF8F4] text-[#4A4843] border border-[#141413]/14 font-mono">
                    {{ __('Admin Portal (:count)', ['count' => $users->total()]) }}
                </span>
            </div>
            <p class="text-xs sm:text-sm theme-text-secondary mt-1">
                {{ __('Configure platform users, access roles (Admin, Operator, Customer), and account credentials.') }}
            </p>
        </div>

        <a href="{{ route('admin.users.create') }}" class="px-4 py-2 rounded-full bg-[#141413] hover:bg-[#9A4E1C] text-[#F3F1EC] font-medium text-xs inline-flex items-center gap-1.5 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            {{ __('Add New User') }}
        </a>
    </div>

    <!-- Filter Bar -->
    <x-card>
        <form method="GET" action="{{ route('admin.users.index') }}" class="grid grid-cols-1 sm:grid-cols-5 gap-4 text-xs">
            <div class="space-y-1.5">
                <label for="user-filter-search" class="text-xs theme-text-secondary font-medium block">{{ __('Search Name / Email / Company') }}</label>
                <input id="user-filter-search" type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('e.g. John Doe...') }}" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none transition-colors">
            </div>

            <div class="space-y-1.5">
                <label for="user-filter-role" class="text-xs theme-text-secondary font-medium block">{{ __('Role') }}</label>
                <select id="user-filter-role" name="role" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none transition-colors">
                    <option value="">{{ __('All Roles') }}</option>
                    <option value="admin" {{ request('role') === 'admin' ? 'selected' : '' }}>{{ __('Admin') }}</option>
                    <option value="operator" {{ request('role') === 'operator' ? 'selected' : '' }}>{{ __('Operator') }}</option>
                    <option value="customer" {{ request('role') === 'customer' ? 'selected' : '' }}>{{ __('Customer') }}</option>
                </select>
            </div>

            <div class="space-y-1.5">
                <label for="user-filter-trade" class="text-xs theme-text-secondary font-medium block">{{ __('Trade Verification') }}</label>
                <select id="user-filter-trade" name="trade_account_status" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none transition-colors">
                    <option value="">{{ __('All Trade Tiers') }}</option>
                    <option value="VERIFIED" {{ request('trade_account_status') === 'VERIFIED' ? 'selected' : '' }}>{{ __('Verified Trade') }}</option>
                    <option value="PENDING_VERIFICATION" {{ request('trade_account_status') === 'PENDING_VERIFICATION' ? 'selected' : '' }}>{{ __('Pending KYB') }}</option>
                    <option value="STANDARD" {{ request('trade_account_status') === 'STANDARD' ? 'selected' : '' }}>{{ __('Standard') }}</option>
                </select>
            </div>

            <div class="space-y-1.5">
                <label for="user-filter-status" class="text-xs theme-text-secondary font-medium block">{{ __('Account Status') }}</label>
                <select id="user-filter-status" name="is_active" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none transition-colors">
                    <option value="">{{ __('All Accounts') }}</option>
                    <option value="1" {{ request('is_active') === '1' ? 'selected' : '' }}>{{ __('Active Only') }}</option>
                    <option value="0" {{ request('is_active') === '0' ? 'selected' : '' }}>{{ __('Inactive Only') }}</option>
                </select>
            </div>

            <div class="flex items-end space-x-2">
                <button type="submit" class="w-full py-2.5 rounded-lg bg-[#141413] hover:bg-[#9A4E1C] text-[#F3F1EC] font-medium text-xs transition-colors cursor-pointer">
                    {{ __('Filter Users') }}
                </button>
                <a href="{{ route('admin.users.index') }}" class="px-3.5 py-2.5 rounded-lg theme-card-elevated theme-text-secondary hover:theme-heading hover:bg-[#EAE6DD] border theme-border transition-colors whitespace-nowrap">
                    {{ __('Reset') }}
                </a>
            </div>
        </form>
    </x-card>

    <!-- Users Table -->
    <x-card :padded="false" class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="theme-card-elevated theme-text-muted uppercase tracking-wider text-[10px] border-b theme-border font-mono">
                    <tr>
                        <th class="py-3.5 px-4">{{ __('User') }}</th>
                        <th class="py-3.5 px-4">{{ __('Role') }}</th>
                        <th class="py-3.5 px-4">{{ __('Company & Tax ID') }}</th>
                        <th class="py-3.5 px-4">{{ __('Trade Tier') }}</th>
                        <th class="py-3.5 px-4">{{ __('Currency') }}</th>
                        <th class="py-3.5 px-4">{{ __('Status') }}</th>
                        <th class="py-3.5 px-4 text-right">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y theme-border theme-text-primary">
                    @forelse($users as $u)
                        <tr class="hover:bg-[#FAF8F4] transition-colors">
                            <td class="py-4 px-4">
                                <span class="font-medium theme-heading block">{{ $u->name }}</span>
                                <span class="text-[11px] theme-text-muted font-mono">{{ $u->email }}</span>
                            </td>
                            <td class="py-4 px-4 font-mono">
                                @php
                                    $roleBadge = match($u->role) {
                                        'admin' => 'bg-[#FBF4EC] text-[#9A4E1C] border-[#B06A2B]/25',
                                        'operator' => 'bg-[#EAE6DD]/80 text-[#141413] border-[#141413]/15',
                                        default => 'bg-[#FAF8F4] text-[#4A4843] border-[#141413]/14'
                                    };
                                @endphp
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-medium uppercase border {{ $roleBadge }}">
                                    {{ __(ucfirst($u->role)) }}
                                </span>
                            </td>
                            <td class="py-4 px-4 theme-text-primary">
                                <span class="block font-medium">{{ $u->company_name ?? '-' }}</span>
                                <span class="text-[11px] font-mono theme-text-muted">
                                    {{ $u->country_code ? $u->country_code . ' : ' : '' }}{{ $u->tax_id ?? ($u->phone ?? '-') }}
                                </span>
                            </td>
                            <td class="py-4 px-4 font-mono">
                                @php
                                    $tradeStatus = $u->trade_account_status ?? 'STANDARD';
                                    $tradeBadge = match($tradeStatus) {
                                        'VERIFIED' => ['class' => 'bg-[#EEF4F0] text-[#3D6B52] border-[#3D6B52]/20', 'label' => __('Verified Trade')],
                                        'PENDING_VERIFICATION' => ['class' => 'bg-[#FBF4EC] text-[#9A4E1C] border-[#B06A2B]/25', 'label' => __('Pending KYB')],
                                        default => ['class' => 'bg-[#FAF8F4] text-[#4A4843] border-[#141413]/14', 'label' => __('Standard')],
                                    };
                                @endphp
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-medium border {{ $tradeBadge['class'] }}">
                                    {{ $tradeBadge['label'] }}
                                </span>
                            </td>
                            <td class="py-4 px-4 font-mono font-medium text-[#9A4E1C]">
                                {{ $u->preferred_currency }}
                            </td>
                            <td class="py-4 px-4">
                                @if($u->is_active)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-medium bg-[#EEF4F0] text-[#3D6B52] border border-[#3D6B52]/20 font-mono">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#3D6B52]"></span> {{ __('Active') }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-medium bg-[#FAF0F0] text-[#9E3B3B] border border-[#9E3B3B]/25 font-mono">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#9E3B3B]"></span> {{ __('Inactive') }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-4 px-4 text-right whitespace-nowrap space-x-2">
                                @if($u->role === 'customer' && $u->trade_account_status !== 'VERIFIED')
                                    <form action="{{ route('admin.users.trade-status', $u) }}" method="POST" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="trade_account_status" value="VERIFIED">
                                        <button type="submit" class="inline-flex px-2.5 py-1 rounded-lg bg-[#EEF4F0] hover:bg-[#3D6B52] text-[#3D6B52] hover:text-white border border-[#3D6B52]/25 text-xs font-medium transition-colors cursor-pointer">
                                            {{ __('Verify KYB') }}
                                        </button>
                                    </form>
                                @endif
                                <a href="{{ route('admin.users.edit', $u) }}" class="inline-flex px-3 py-1 rounded-lg theme-card-elevated hover:bg-[#141413] hover:text-[#F3F1EC] theme-heading border theme-border text-xs font-medium transition-colors">
                                    {{ __('Edit') }}
                                </a>
                                @if(auth()->id() !== $u->id)
                                    <form action="{{ route('admin.users.destroy', $u) }}" method="POST" class="inline" onsubmit="return confirm(@js(__('Are you sure you want to delete this user?')));">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex px-2.5 py-1 rounded-lg text-[#9E3B3B] hover:bg-[#FAF0F0] border border-[#9E3B3B]/20 text-xs font-medium transition-colors cursor-pointer">
                                            {{ __('Delete') }}
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center theme-text-muted">{{ __('No users found matching query.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($users->hasPages())
            <div class="p-4 border-t theme-border theme-card-elevated">
                {{ $users->links() }}
            </div>
        @endif
    </x-card>
</div>
@endsection
