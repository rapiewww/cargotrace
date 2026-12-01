@props([
    'label' => null,
    'name' => null,
    'id' => null,
    'type' => 'text',
    'value' => null,
    'placeholder' => null,
    'required' => false,
    'error' => null,
    'hint' => null,
    'mono' => false,
])

@php
    $id = $id ?? $name ?? uniqid('input-');
    $font = $mono ? 'font-mono' : 'font-sans';
@endphp

<div class="space-y-1.5 w-full">
    @if($label)
        <label for="{{ $id }}" class="text-xs font-medium theme-text-secondary block">
            {{ $label }} @if($required)<span class="text-[#9A4E1C]">*</span>@endif
        </label>
    @endif

    <div class="relative">
        <input
            type="{{ $type }}"
            id="{{ $id }}"
            name="{{ $name }}"
            value="{{ $value ?? old($name) }}"
            placeholder="{{ $placeholder }}"
            @if($required) required @endif
            {{ $attributes->merge(['class' => "w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border text-xs sm:text-sm {$font} focus:ring-1 focus:ring-[#9A4E1C]/30 focus:border-[#9A4E1C] focus:outline-none transition-colors duration-200"]) }}
        >
    </div>

    @if($error || ($name && $errors->has($name)))
        <p class="text-[11px] text-[#9E3B3B] mt-1">{{ $error ?? $errors->first($name) }}</p>
    @elseif($hint)
        <p class="text-[11px] theme-text-muted mt-1">{{ $hint }}</p>
    @endif
</div>
