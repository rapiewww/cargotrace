@props([
    'size' => 'sm', // 'sm', 'md', 'lg'
    'variant' => 'ink', // 'ink', 'paper'
])

@php
    $boxClasses = match ($size) {
        'lg' => 'w-9 h-9 rounded-md',
        'md' => 'w-8 h-8 rounded-md',
        default => 'w-7 h-7 rounded-sm',
    };

    $svgClasses = match ($size) {
        'lg' => 'w-5 h-5',
        'md' => 'w-[18px] h-[18px]',
        default => 'w-4 h-4',
    };

    $toneClasses = match ($variant) {
        'paper' => 'bg-[#F3F1EC] text-[#141413] group-hover:bg-[#D4914A] group-hover:text-[#141413]',
        default => 'bg-[#141413] text-[#F3F1EC] group-hover:bg-[#9A4E1C]',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center justify-center shrink-0 transition-colors {$boxClasses} {$toneClasses}"]) }}>
    <svg class="{{ $svgClasses }}" viewBox="0 0 24 24" fill="none" aria-hidden="true">
        <path d="M12 2.25L20.25 7v10L12 21.75 3.75 17V7L12 2.25Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
        <path d="M3.75 7l3 1.75M20.25 7l-3 1.75M12 2.25V5.25" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
        <path d="M8.75 15.25V8.75l6.5 6.5V8.75" stroke="currentColor" stroke-width="1.95" stroke-linecap="round" stroke-linejoin="round"/>
    </svg>
</span>
