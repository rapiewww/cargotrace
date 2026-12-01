@props([
    'type' => 'success', // 'success', 'error', 'info', 'warning'
    'message' => null,
])

@php
    $style = match($type) {
        'error', 'danger' => ['bg' => 'bg-[#FAF0F0] border-[#9E3B3B]/25 text-[#9E3B3B]', 'dot' => 'bg-[#9E3B3B]'],
        'warning' => ['bg' => 'bg-[#FBF4EC] border-[#B06A2B]/25 text-[#9A4E1C]', 'dot' => 'bg-[#B06A2B]'],
        'info' => ['bg-[#FAF8F4] border-[#141413]/15 text-[#141413]', 'dot' => 'bg-[#4A4843]'],
        default => ['bg' => 'bg-[#EEF4F0] border-[#3D6B52]/25 text-[#3D6B52]', 'dot' => 'bg-[#3D6B52]'],
    };
@endphp

<div
    x-data="{ show: true }"
    x-show="show"
    {{ $attributes->merge(['class' => "p-4 rounded-xl {$style['bg']} border text-xs flex items-center justify-between transition-colors duration-200"]) }}
>
    <div class="flex items-center space-x-2.5">
        <span class="w-2 h-2 rounded-full {{ $style['dot'] }}"></span>
        <span class="font-medium">{{ $message ?? $slot }}</span>
    </div>
    <button type="button" onclick="this.closest('.p-4').remove()" class="text-[#6B6760] hover:text-[#141413] text-base leading-none pl-4 cursor-pointer" aria-label="{{ __('Dismiss') }}">&times;</button>
</div>
