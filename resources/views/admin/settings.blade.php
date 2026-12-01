@extends('layouts.app')

@section('content')
<div class="px-4 sm:px-6 lg:px-8 py-8 space-y-6 max-w-4xl mx-auto">
    <!-- Header -->
    <div class="space-y-1.5">
        <div class="flex items-center space-x-2 text-xs theme-text-muted font-mono">
            <a href="{{ route('dashboard') }}" class="hover:text-[#9A4E1C] transition-colors">{{ __('Platform') }}</a>
            <span>&rarr;</span>
            <span class="text-[#9A4E1C]">{{ __('System Settings') }}</span>
        </div>
        <h1 class="font-display text-2xl sm:text-3xl font-normal tracking-[-0.02em] theme-heading">
            {{ __('Platform Operations Settings') }}
        </h1>
        <p class="text-xs sm:text-sm theme-text-secondary">
            {{ __('Configure dynamic per-mode delay severity thresholds and trigger fleet-wide ETA re-evaluation.') }}
        </p>
    </div>

    @if($errors->any())
        <div class="p-4 rounded-xl bg-[#FAF0F0] border border-[#9E3B3B]/25 text-[#9E3B3B] text-xs space-y-1">
            <div class="font-medium">{{ __('Error updating settings:') }}</div>
            <ul class="list-disc list-inside">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <!-- Settings Form (2 cols) -->
        <div class="md:col-span-2 space-y-6">
            <x-card class="space-y-6">
                <div>
                    <h2 class="font-display text-lg font-normal theme-heading">{{ __('ETA Delay Severity Thresholds (Per Mode)') }}</h2>
                    <p class="text-xs theme-text-secondary mt-0.5">
                        {{ __('Define hour variances that classify consignments into LOW, MEDIUM, or HIGH delay risk by transport mode.') }}
                    </p>
                </div>

                <form action="{{ route('admin.settings.update') }}" method="POST" class="space-y-6 text-xs">
                    @csrf

                    <!-- SEA THRESHOLDS CARD -->
                    <div class="p-4 rounded-xl theme-card-elevated border theme-border space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="font-medium theme-heading text-xs flex items-center gap-2">
                                <x-mode-icon mode="SEA" class="w-4 h-4 text-[#9A4E1C]" />
                                <span>{{ __('Sea Freight (SEA)') }}</span>
                            </span>
                            <span class="text-[11px] theme-text-muted font-mono">{{ __('Default:') }} 12h / 48h</span>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div class="space-y-1">
                                <label for="delay_sea_low_hours" class="text-xs theme-text-secondary font-medium block">
                                    {{ __('Low threshold (hours)') }} <span class="text-[#9A4E1C]">*</span>
                                </label>
                                <div class="relative">
                                    <input id="delay_sea_low_hours" type="number" step="0.5" name="delay_sea_low_hours" value="{{ old('delay_sea_low_hours', $seaThresholds['low']) }}" required class="w-full px-3 py-2 pr-14 rounded-lg theme-input border theme-border font-mono focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
                                    <span class="absolute right-3 top-2 theme-text-muted text-xs font-mono">{{ __('hours') }}</span>
                                </div>
                            </div>
                            <div class="space-y-1">
                                <label for="delay_sea_medium_hours" class="text-xs theme-text-secondary font-medium block">
                                    {{ __('Medium threshold (hours)') }} <span class="text-[#9A4E1C]">*</span>
                                </label>
                                <div class="relative">
                                    <input id="delay_sea_medium_hours" type="number" step="0.5" name="delay_sea_medium_hours" value="{{ old('delay_sea_medium_hours', $seaThresholds['medium']) }}" required class="w-full px-3 py-2 pr-14 rounded-lg theme-input border theme-border font-mono focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
                                    <span class="absolute right-3 top-2 theme-text-muted text-xs font-mono">{{ __('hours') }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- AIR THRESHOLDS CARD -->
                    <div class="p-4 rounded-xl theme-card-elevated border theme-border space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="font-medium theme-heading text-xs flex items-center gap-2">
                                <x-mode-icon mode="AIR" class="w-4 h-4 text-[#9A4E1C]" />
                                <span>{{ __('Air Freight (AIR)') }}</span>
                            </span>
                            <span class="text-[11px] theme-text-muted font-mono">{{ __('Default:') }} 3h / 12h</span>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div class="space-y-1">
                                <label for="delay_air_low_hours" class="text-xs theme-text-secondary font-medium block">
                                    {{ __('Low threshold (hours)') }} <span class="text-[#9A4E1C]">*</span>
                                </label>
                                <div class="relative">
                                    <input id="delay_air_low_hours" type="number" step="0.5" name="delay_air_low_hours" value="{{ old('delay_air_low_hours', $airThresholds['low']) }}" required class="w-full px-3 py-2 pr-14 rounded-lg theme-input border theme-border font-mono focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
                                    <span class="absolute right-3 top-2 theme-text-muted text-xs font-mono">{{ __('hours') }}</span>
                                </div>
                            </div>
                            <div class="space-y-1">
                                <label for="delay_air_medium_hours" class="text-xs theme-text-secondary font-medium block">
                                    {{ __('Medium threshold (hours)') }} <span class="text-[#9A4E1C]">*</span>
                                </label>
                                <div class="relative">
                                    <input id="delay_air_medium_hours" type="number" step="0.5" name="delay_air_medium_hours" value="{{ old('delay_air_medium_hours', $airThresholds['medium']) }}" required class="w-full px-3 py-2 pr-14 rounded-lg theme-input border theme-border font-mono focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
                                    <span class="absolute right-3 top-2 theme-text-muted text-xs font-mono">{{ __('hours') }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ROAD THRESHOLDS CARD -->
                    <div class="p-4 rounded-xl theme-card-elevated border theme-border space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="font-medium theme-heading text-xs flex items-center gap-2">
                                <x-mode-icon mode="ROAD" class="w-4 h-4 text-[#9A4E1C]" />
                                <span>{{ __('Road Freight (ROAD)') }}</span>
                            </span>
                            <span class="text-[11px] theme-text-muted font-mono">{{ __('Default:') }} 6h / 24h</span>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div class="space-y-1">
                                <label for="delay_road_low_hours" class="text-xs theme-text-secondary font-medium block">
                                    {{ __('Low threshold (hours)') }} <span class="text-[#9A4E1C]">*</span>
                                </label>
                                <div class="relative">
                                    <input id="delay_road_low_hours" type="number" step="0.5" name="delay_road_low_hours" value="{{ old('delay_road_low_hours', $roadThresholds['low']) }}" required class="w-full px-3 py-2 pr-14 rounded-lg theme-input border theme-border font-mono focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
                                    <span class="absolute right-3 top-2 theme-text-muted text-xs font-mono">{{ __('hours') }}</span>
                                </div>
                            </div>
                            <div class="space-y-1">
                                <label for="delay_road_medium_hours" class="text-xs theme-text-secondary font-medium block">
                                    {{ __('Medium threshold (hours)') }} <span class="text-[#9A4E1C]">*</span>
                                </label>
                                <div class="relative">
                                    <input id="delay_road_medium_hours" type="number" step="0.5" name="delay_road_medium_hours" value="{{ old('delay_road_medium_hours', $roadThresholds['medium']) }}" required class="w-full px-3 py-2 pr-14 rounded-lg theme-input border theme-border font-mono focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
                                    <span class="absolute right-3 top-2 theme-text-muted text-xs font-mono">{{ __('hours') }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-1.5 pt-2 border-t theme-border">
                        <label for="free_days_after_arrival" class="text-xs theme-text-secondary font-medium block">
                            {{ __('Terminal Free Time Allowance (Days After Arrival)') }} <span class="text-[#9A4E1C]">*</span>
                        </label>
                        <input id="free_days_after_arrival" type="number" min="0" step="1" name="free_days_after_arrival" value="{{ old('free_days_after_arrival', $freeDays) }}" required class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
                        <span class="text-[11px] theme-text-muted block">
                            {{ __('Standard calendar days granted after arrival before container/cargo is flagged as exceeding free-time limit (default: 5 days).') }}
                        </span>
                    </div>

                    <div class="pt-4 border-t theme-border flex justify-end">
                        <button type="submit" class="px-5 py-2.5 rounded-full bg-[#141413] hover:bg-[#9A4E1C] text-[#F3F1EC] font-medium text-xs transition-colors cursor-pointer">
                            {{ __('Save Settings') }}
                        </button>
                    </div>
                </form>
            </x-card>
        </div>

        <!-- Re-evaluate Active Shipments Panel (1 col) -->
        <div class="space-y-6">
            <x-card class="space-y-4">
                <div>
                    <h3 class="font-display text-lg font-normal theme-heading">{{ __('Active tracking status') }}</h3>
                    <div class="mt-3 space-y-2 text-xs font-mono">
                        <div class="p-3 rounded-lg theme-card-elevated border theme-border flex justify-between">
                            <span class="theme-text-secondary">{{ __('Active Shipments:') }}</span>
                            <span class="font-medium theme-heading tabular-nums">{{ $activeShipmentsCount }}</span>
                        </div>
                        <div class="p-3 rounded-lg theme-card-elevated border theme-border flex justify-between">
                            <span class="theme-text-secondary">{{ __('Currently Delayed:') }}</span>
                            <span class="font-medium text-[#9A4E1C] tabular-nums">{{ $delayedShipmentsCount }}</span>
                        </div>
                    </div>
                </div>

                <div class="pt-3 border-t theme-border space-y-3">
                    <p class="text-[11px] theme-text-secondary leading-relaxed">
                        {{ __('Re-evaluate ETA variances for all active (non-delivered) shipments against the newly configured thresholds.') }}
                    </p>
                    <form action="{{ route('admin.settings.reevaluate') }}" method="POST">
                        @csrf
                        <button type="submit" class="w-full py-2.5 rounded-lg theme-card-elevated hover:bg-[#141413] hover:text-[#F3F1EC] theme-heading border border-[#141413]/20 font-medium text-xs transition-colors cursor-pointer">
                            {{ __('Re-Evaluate Active Shipments') }}
                        </button>
                    </form>
                </div>
            </x-card>
        </div>
    </div>
</div>
@endsection
