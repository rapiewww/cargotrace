@props([
    'label',
    'value',
    'unit' => null,
    'trend' => null,
    'trendType' => 'neutral', // 'positive', 'negative', 'warning', 'neutral'
    'icon' => null,
    'pulse' => false,
    'color' => 'white', // 'white', 'teal', 'amber', 'emerald', 'rose'
])

@php
    $colorClasses = [
        'white' => 'theme-heading',
        'teal' => 'text-[#4A4843]',
        'amber' => 'text-[#9A4E1C]',
        'emerald' => 'text-[#3D6B52]',
        'rose' => 'text-[#9E3B3B]',
    ][$color] ?? 'theme-heading';

    $trendBadge = match($trendType) {
        'positive' => 'bg-[#EEF4F0] text-[#3D6B52] border-[#3D6B52]/20',
        'warning' => 'bg-[#FBF4EC] text-[#9A4E1C] border-[#B06A2B]/25',
        'negative' => 'bg-[#FAF0F0] text-[#9E3B3B] border-[#9E3B3B]/25',
        default => 'bg-[#FAF8F4] text-[#4A4843] border-[#141413]/12',
    };
@endphp

<div {{ $attributes->merge(['class' => 'rounded-xl theme-card border p-5 flex flex-col justify-between space-y-3 transition-colors duration-200']) }}>
    <div class="flex items-center justify-between">
        <span class="text-xs theme-text-muted font-medium flex items-center gap-1.5">
            @if($pulse)
                <span class="w-1.5 h-1.5 rounded-full bg-[#3D6B52]"></span>
            @endif
            {{ $label }}
        </span>
        @if($icon)
            <div class="theme-text-muted">
                {{ $icon }}
            </div>
        @endif
    </div>

    <div class="flex items-baseline justify-between gap-2">
        <div class="flex items-baseline space-x-1.5">
            <span class="font-display text-2xl sm:text-3xl font-normal tracking-tight {{ $colorClasses }} tabular-nums">{{ $value }}</span>
            @if($unit)
                <span class="text-xs theme-text-muted font-normal">{{ $unit }}</span>
            @endif
        </div>
        @if($trend)
            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-medium font-mono border {{ $trendBadge }}">
                {{ $trend }}
            </span>
        @endif
    </div>
</div>
