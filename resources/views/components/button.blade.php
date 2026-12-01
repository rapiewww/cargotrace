@props([
    'variant' => 'primary', // 'primary', 'secondary', 'ghost', 'danger', 'teal'
    'size' => 'md', // 'sm', 'md', 'lg'
    'type' => 'button',
    'href' => null,
])

@php
    $baseStyles = "inline-flex items-center justify-center font-medium transition-colors duration-150 active:scale-[0.99] disabled:opacity-50 disabled:pointer-events-none rounded-full cursor-pointer";

    $sizeStyles = match($size) {
        'sm' => 'px-3.5 py-1.5 text-xs',
        'lg' => 'px-6 py-3 text-sm',
        default => 'px-4 py-2 text-xs',
    };

    $variantStyles = match($variant) {
        'primary', 'teal' => 'bg-[#141413] hover:bg-[#9A4E1C] text-[#F3F1EC]',
        'secondary' => 'bg-white hover:bg-[#FAF8F4] text-[#141413] border border-[#141413]/15',
        'danger' => 'bg-[#FAF0F0] hover:bg-[#F3E2E2] text-[#9E3B3B] border border-[#9E3B3B]/25',
        'ghost' => 'bg-transparent hover:bg-[#141413]/5 text-[#4A4843] hover:text-[#141413]',
        default => 'bg-white hover:bg-[#FAF8F4] text-[#141413] border border-[#141413]/15',
    };
@endphp

@if($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => "{$baseStyles} {$sizeStyles} {$variantStyles}"]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => "{$baseStyles} {$sizeStyles} {$variantStyles}"]) }}>
        {{ $slot }}
    </button>
@endif
