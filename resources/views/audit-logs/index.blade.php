@extends('layouts.app')

@section('content')
<div class="px-4 sm:px-6 lg:px-8 py-8 space-y-6 max-w-[1600px] mx-auto">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="font-display text-2xl sm:text-3xl font-normal tracking-[-0.02em] theme-heading">
                    {{ __('System Audit Trail') }}
                </h1>
                <span class="text-xs px-2.5 py-0.5 rounded-full bg-[#FAF8F4] text-[#4A4843] border border-[#141413]/14 font-mono">
                    {{ __('Immutable Trail') }}
                </span>
            </div>
            <p class="text-xs sm:text-sm theme-text-secondary mt-1">
                {{ __('Chronological record of status advancements, milestone updates, and exception reports.') }}
            </p>
        </div>
    </div>

    <!-- Filter Bar -->
    <x-card>
        <form method="GET" action="{{ route('operations.audit-logs') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
            <div class="space-y-1.5">
                <label for="audit-filter-action" class="text-xs theme-text-secondary font-medium block">{{ __('Action Type') }}</label>
                <select id="audit-filter-action" name="action" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none transition-colors">
                    <option value="">{{ __('All Actions') }}</option>
                    @foreach($actions as $act)
                        <option value="{{ $act }}" {{ request('action') === $act ? 'selected' : '' }}>{{ $act }}</option>
                    @endforeach
                </select>
            </div>
            <div class="space-y-1.5">
                <label for="audit-filter-user" class="text-xs theme-text-secondary font-medium block">{{ __('User') }}</label>
                <select id="audit-filter-user" name="user_id" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none transition-colors">
                    <option value="">{{ __('All Users') }}</option>
                    @foreach($users as $u)
                        <option value="{{ $u->id }}" {{ (string) request('user_id') === (string) $u->id ? 'selected' : '' }}>
                            {{ $u->name }} ({{ __(ucfirst($u->role)) }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end space-x-2">
                <button type="submit" class="w-full py-2.5 rounded-lg bg-[#141413] hover:bg-[#9A4E1C] text-[#F3F1EC] font-medium text-xs transition-colors cursor-pointer">
                    {{ __('Filter Logs') }}
                </button>
                <a href="{{ route('operations.audit-logs') }}" class="px-3.5 py-2.5 rounded-lg theme-card-elevated theme-text-secondary hover:theme-heading hover:bg-[#EAE6DD] border theme-border transition-colors">
                    {{ __('Reset') }}
                </a>
            </div>
        </form>
    </x-card>

    <!-- Logs Table -->
    <x-card :padded="false" class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs font-mono">
                <thead class="theme-card-elevated theme-text-muted uppercase tracking-wider text-[10px] border-b theme-border font-sans font-semibold">
                    <tr>
                        <th class="py-3.5 px-4">{{ __('Timestamp') }}</th>
                        <th class="py-3.5 px-4">{{ __('Action') }}</th>
                        <th class="py-3.5 px-4">{{ __('Actor') }}</th>
                        <th class="py-3.5 px-4">{{ __('Auditable Target') }}</th>
                        <th class="py-3.5 px-4">{{ __('IP Address') }}</th>
                        <th class="py-3.5 px-4">{{ __('Change Payload') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y theme-border">
                    @forelse($logs as $l)
                        <tr class="hover:bg-[#FAF8F4] transition-colors">
                            <td class="py-4 px-4 theme-text-muted whitespace-nowrap tabular-nums">
                                {{ $l->created_at?->format('Y-m-d H:i:s') }}
                            </td>
                            <td class="py-4 px-4">
                                <span class="px-2 py-0.5 rounded theme-card-elevated border theme-border text-[10px] font-medium text-[#9A4E1C]">
                                    {{ $l->action }}
                                </span>
                            </td>
                            <td class="py-4 px-4 font-sans">
                                @if($l->user)
                                    <span class="font-medium theme-heading block">{{ $l->user->name }}</span>
                                    <span class="text-[10px] theme-text-muted uppercase font-mono">{{ __(ucfirst($l->user->role)) }}</span>
                                @else
                                    <span class="theme-text-muted italic">{{ __('System Automation') }}</span>
                                @endif
                            </td>
                            <td class="py-4 px-4">
                                <span class="theme-text-primary block">{{ class_basename($l->auditable_type) }} #{{ $l->auditable_id }}</span>
                            </td>
                            <td class="py-4 px-4 theme-text-muted tabular-nums">
                                {{ $l->ip_address ?? '127.0.0.1' }}
                            </td>
                            <td class="py-4 px-4 max-w-xs truncate">
                                @if($l->new_values)
                                    <span class="text-[11px] theme-text-secondary font-mono">{{ json_encode($l->new_values) }}</span>
                                @else
                                    <span class="theme-text-muted">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center theme-text-muted font-sans">{{ __('No audit logs recorded matching this filter.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($logs->hasPages())
            <div class="p-4 border-t theme-border theme-card-elevated font-sans">
                {{ $logs->links() }}
            </div>
        @endif
    </x-card>
</div>
@endsection
