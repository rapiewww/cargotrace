@props([
    'source' => 'SIMULATED', // 'LIVE', 'CACHED', 'SIMULATED'
    'type' => null, // e.g., 'OpenWeatherMap', 'FX Exchange', 'News Wire'
])

@php
    $style = match(strtoupper((string) $source)) {
        'LIVE' => ['class' => 'bg-emerald-50 text-[#15803D] border-[#15803D]/25', 'dot' => 'bg-[#15803D]', 'label' => __('LIVE')],
        'CACHED' => ['class' => 'bg-[#FAF8F4] text-[#4A4843] border-[#141413]/15', 'dot' => 'bg-[#6B6760]', 'label' => __('CACHED')],
        default => ['class' => 'bg-amber-50 text-[#9A4E1C] border-dashed border-[#9A4E1C]/45', 'dot' => 'bg-[#9A4E1C]', 'label' => __('SIMULATED')],
    };
@endphp

<span {{ $attributes->merge(['class' => "px-2 py-0.5 rounded-full text-[9px] font-mono font-medium tracking-wider uppercase border inline-flex items-center gap-1.5 {$style['class']}"]) }}>
    <span class="w-1.5 h-1.5 rounded-full {{ $style['dot'] }}"></span>
    <span>{{ $style['label'] }}</span>
    @if($type)
        <span class="text-[#6B6760] font-sans font-normal">&bull; {{ $type }}</span>
    @endif
</span>
