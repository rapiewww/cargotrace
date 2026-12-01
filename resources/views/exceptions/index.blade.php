@extends('layouts.app')

@section('content')
<div class="px-4 sm:px-6 lg:px-8 py-8 space-y-6 max-w-[1600px] mx-auto">
    <!-- Header & Summary Cards -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="font-display text-2xl sm:text-3xl font-normal tracking-[-0.02em] theme-heading">
                    {{ __('Operational Exceptions') }}
                </h1>
                <span class="text-xs px-2.5 py-0.5 rounded-full bg-[#FAF0F0] text-[#9E3B3B] border border-[#9E3B3B]/25 font-mono font-medium">
                    {{ __('Incident Command') }}
                </span>
            </div>
            <p class="text-xs sm:text-sm theme-text-secondary mt-1">
                {{ __('Manage customs holds, weather delays, and operational incident reports across all sea, air, and road corridors.') }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 text-xs font-mono">
            <span class="px-3 py-1.5 rounded-full bg-[#FAF0F0] border border-[#9E3B3B]/25 text-[#9E3B3B] font-medium inline-flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-[#9E3B3B]"></span>
                {{ __(':count Open', ['count' => $counts['open']]) }}
            </span>
            <span class="px-3 py-1.5 rounded-full bg-[#FBF4EC] border border-[#B06A2B]/25 text-[#9A4E1C] font-medium inline-flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-[#B06A2B]"></span>
                {{ __(':count Investigating', ['count' => $counts['investigating']]) }}
            </span>
            <span class="px-3 py-1.5 rounded-full bg-[#EEF4F0] border border-[#3D6B52]/20 text-[#3D6B52] font-medium inline-flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-[#3D6B52]"></span>
                {{ __(':count Resolved', ['count' => $counts['resolved']]) }}
            </span>
        </div>
    </div>

    <!-- Filter Bar -->
    <x-card>
        <form method="GET" action="{{ route('operations.exceptions') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-4 text-xs">
            <div class="space-y-1.5">
                <label for="exc-filter-status" class="text-xs font-medium theme-text-secondary block">{{ __('Status') }}</label>
                <select id="exc-filter-status" name="status" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none transition-colors">
                    <option value="">{{ __('All Statuses') }}</option>
                    <option value="OPEN" {{ request('status') === 'OPEN' ? 'selected' : '' }}>OPEN</option>
                    <option value="INVESTIGATING" {{ request('status') === 'INVESTIGATING' ? 'selected' : '' }}>INVESTIGATING</option>
                    <option value="RESOLVED" {{ request('status') === 'RESOLVED' ? 'selected' : '' }}>RESOLVED</option>
                </select>
            </div>
            <div class="space-y-1.5">
                <label for="exc-filter-severity" class="text-xs font-medium theme-text-secondary block">{{ __('Severity') }}</label>
                <select id="exc-filter-severity" name="severity" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none transition-colors">
                    <option value="">{{ __('All Severities') }}</option>
                    <option value="LOW" {{ request('severity') === 'LOW' ? 'selected' : '' }}>LOW</option>
                    <option value="MEDIUM" {{ request('severity') === 'MEDIUM' ? 'selected' : '' }}>MEDIUM</option>
                    <option value="HIGH" {{ request('severity') === 'HIGH' ? 'selected' : '' }}>HIGH</option>
                    <option value="CRITICAL" {{ request('severity') === 'CRITICAL' ? 'selected' : '' }}>CRITICAL</option>
                </select>
            </div>
            <div class="space-y-1.5">
                <label for="exc-filter-code" class="text-xs font-medium theme-text-secondary block">{{ __('Exception Code') }}</label>
                <select id="exc-filter-code" name="code" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none transition-colors">
                    <option value="">{{ __('All Codes') }}</option>
                    <option value="CUSTOMS_HOLD" {{ request('code') === 'CUSTOMS_HOLD' ? 'selected' : '' }}>CUSTOMS_HOLD</option>
                    <option value="WEATHER_DELAY" {{ request('code') === 'WEATHER_DELAY' ? 'selected' : '' }}>WEATHER_DELAY</option>
                    <option value="PORT_CONGESTION" {{ request('code') === 'PORT_CONGESTION' ? 'selected' : '' }}>PORT_CONGESTION</option>
                    <option value="DAMAGED" {{ request('code') === 'DAMAGED' ? 'selected' : '' }}>DAMAGED</option>
                    <option value="MISROUTED" {{ request('code') === 'MISROUTED' ? 'selected' : '' }}>MISROUTED</option>
                    <option value="DOCUMENTATION_ISSUE" {{ request('code') === 'DOCUMENTATION_ISSUE' ? 'selected' : '' }}>DOCUMENTATION_ISSUE</option>
                    <option value="FLIGHT_OFFLOAD" {{ request('code') === 'FLIGHT_OFFLOAD' ? 'selected' : '' }}>FLIGHT_OFFLOAD</option>
                    <option value="BORDER_QUEUE" {{ request('code') === 'BORDER_QUEUE' ? 'selected' : '' }}>BORDER_QUEUE</option>
                    <option value="VEHICLE_BREAKDOWN" {{ request('code') === 'VEHICLE_BREAKDOWN' ? 'selected' : '' }}>VEHICLE_BREAKDOWN</option>
                </select>
            </div>
            <div class="flex items-end space-x-2">
                <button type="submit" class="w-full py-2.5 rounded-lg bg-[#141413] hover:bg-[#9A4E1C] text-[#F3F1EC] font-medium text-xs transition-colors cursor-pointer">
                    {{ __('Filter Incidents') }}
                </button>
                <a href="{{ route('operations.exceptions') }}" class="px-3.5 py-2.5 rounded-lg theme-card-elevated theme-text-secondary hover:theme-heading hover:bg-[#EAE6DD] border theme-border transition-colors">
                    {{ __('Reset') }}
                </a>
            </div>
        </form>
    </x-card>

    <!-- Exceptions List Table -->
    <x-card :padded="false" class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="theme-card-elevated theme-text-muted uppercase tracking-wider text-[10px] border-b theme-border font-mono">
                    <tr>
                        <th class="py-3.5 px-4">{{ __('Tracking no.') }}</th>
                        <th class="py-3.5 px-4">{{ __('Code & Severity') }}</th>
                        <th class="py-3.5 px-4">{{ __('Incident Title') }}</th>
                        <th class="py-3.5 px-4">{{ __('Status') }}</th>
                        <th class="py-3.5 px-4">{{ __('Detected At') }}</th>
                        <th class="py-3.5 px-4 text-right">{{ __('Action / Resolution') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y theme-border">
                    @forelse($exceptions as $exc)
                        <tr class="hover:bg-[#FAF8F4] transition-colors">
                            <td class="py-4 px-4 font-mono font-medium text-[#141413]">
                                <a href="{{ route('shipments.show', $exc->shipment) }}" class="hover:text-[#9A4E1C] hover:underline transition-colors">
                                    {{ $exc->shipment->tracking_number }}
                                </a>
                                <span class="text-[11px] theme-text-muted block font-sans font-normal mt-0.5">
                                    {{ $exc->shipment->originLocation->short_name }} {{ __('to') }} {{ $exc->shipment->destinationLocation->short_name }} ({{ $exc->shipment->originLocation->display_code }} &rarr; {{ $exc->shipment->destinationLocation->display_code }})
                                </span>
                            </td>
                            <td class="py-4 px-4 font-mono">
                                <span class="font-medium block theme-heading">{{ $exc->exception_code }}</span>
                                <span class="text-[10px] px-2 py-0.5 rounded font-medium uppercase inline-block mt-1 border {{ $exc->severity === 'HIGH' || $exc->severity === 'CRITICAL' ? 'bg-[#FAF0F0] text-[#9E3B3B] border-[#9E3B3B]/25' : ($exc->severity === 'MEDIUM' ? 'bg-[#FBF4EC] text-[#9A4E1C] border-[#B06A2B]/25' : 'bg-[#FAF8F4] text-[#4A4843] border-[#141413]/14') }}">
                                    {{ $exc->severity }}
                                </span>
                            </td>
                            <td class="py-4 px-4">
                                <div class="font-medium theme-heading">{{ $exc->title }}</div>
                                <div class="text-[11px] theme-text-secondary mt-0.5 max-w-sm">{{ Str::limit($exc->description, 100) }}</div>
                                @if($exc->resolution_notes)
                                    <div class="text-[11px] text-[#3D6B52] mt-1 font-mono">{{ __('Resolution:') }} {{ $exc->resolution_notes }}</div>
                                @endif
                            </td>
                            <td class="py-4 px-4">
                                @php
                                    $stClass = match($exc->status) {
                                        'OPEN' => 'bg-[#FAF0F0] text-[#9E3B3B] border-[#9E3B3B]/25',
                                        'INVESTIGATING' => 'bg-[#FBF4EC] text-[#9A4E1C] border-[#B06A2B]/25',
                                        'RESOLVED' => 'bg-[#EEF4F0] text-[#3D6B52] border-[#3D6B52]/20',
                                        default => 'bg-[#FAF8F4] theme-text-secondary border-[#141413]/14'
                                    };
                                    $stDot = match($exc->status) {
                                        'OPEN' => 'bg-[#9E3B3B]',
                                        'INVESTIGATING' => 'bg-[#B06A2B]',
                                        'RESOLVED' => 'bg-[#3D6B52]',
                                        default => 'bg-[#8E897F]'
                                    };
                                @endphp
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-medium border uppercase tracking-wider inline-flex items-center gap-1.5 font-mono {{ $stClass }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $stDot }}"></span>
                                    {{ $exc->status }}
                                </span>
                            </td>
                            <td class="py-4 px-4 font-mono theme-text-muted tabular-nums">
                                {{ $exc->detected_at?->format('M d, H:i') }}
                            </td>
                            <td class="py-4 px-4 text-right whitespace-nowrap">
                                @if($exc->status !== 'RESOLVED')
                                    <form action="{{ route('operations.exceptions.update', $exc) }}" method="POST" class="inline-flex items-center space-x-2">
                                        @csrf
                                        @method('PATCH')
                                        <select name="status" class="px-2.5 py-1.5 rounded-lg theme-input border theme-border text-[11px] focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none font-mono">
                                            @if($exc->status === 'OPEN')
                                                <option value="INVESTIGATING">INVESTIGATING</option>
                                            @endif
                                            <option value="RESOLVED">RESOLVED</option>
                                        </select>
                                        <input type="text" name="resolution_notes" placeholder="{{ __('Resolution remark...') }}" class="px-2.5 py-1.5 rounded-lg theme-input border theme-border text-[11px] w-36 focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
                                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#141413] hover:bg-[#9A4E1C] text-[#F3F1EC] font-medium text-[11px] transition-colors cursor-pointer">
                                            {{ __('Update') }}
                                        </button>
                                    </form>
                                @else
                                    <span class="text-[#3D6B52] text-[11px] font-mono">{{ __('Resolved') }} &bull; {{ $exc->resolved_at?->format('M d') }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center theme-text-muted">{{ __('No exceptions logged matching the filter.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($exceptions->hasPages())
            <div class="p-4 border-t theme-border theme-card-elevated">
                {{ $exceptions->links() }}
            </div>
        @endif
    </x-card>
</div>
@endsection
