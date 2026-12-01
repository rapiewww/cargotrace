@props([
    'mode' => 'SEA', // SEA, AIR, ROAD
    'size' => 'sm',  // 'xs', 'sm', 'md'
])

@php
    $normalizedMode = strtoupper((string) ($mode ?? 'SEA'));

    $label = match($normalizedMode) {
        'AIR' => __('Air'),
        'ROAD' => __('Road'),
        default => __('Sea'),
    };

    $sizeClasses = match($size) {
        'xs' => 'px-2 py-0.5 text-[10px] gap-1',
        'md' => 'px-3 py-1 text-xs gap-1.5',
        default => 'px-2.5 py-0.5 text-[11px] gap-1.5',
    };

    $iconSize = match($size) {
        'xs' => 'w-3 h-3',
        'md' => 'w-4 h-4',
        default => 'w-3.5 h-3.5',
    };
@endphp

<span {{ $attributes->merge(['class' => "rounded-full font-normal border border-[#141413]/12 bg-[#FAF8F4] text-[#4A4843] inline-flex items-center whitespace-nowrap {$sizeClasses} font-sans"]) }} title="{{ __('Transport mode: :mode', ['mode' => $label]) }}">
    <x-mode-icon :mode="$normalizedMode" :class="$iconSize . ' text-[#6B6760]'" />
    <span>{{ $label }}</span>
</span>
