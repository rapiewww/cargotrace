@props([
    'variant' => 'default', // status: CREATED, BOOKED, PICKED_UP, IN_TRANSIT, DELIVERED; severity: LOW, MEDIUM, HIGH; or color: teal, emerald, amber, rose, slate
    'pulse' => false,
    'size' => 'sm', // 'xs', 'sm', 'md'
])

@php
    $style = match(strtoupper((string) $variant)) {
        'DELIVERED', 'RESOLVED', 'EMERALD', 'ON_TIME' => ['bg' => 'bg-[#EEF4F0] text-[#3D6B52] border-[#3D6B52]/20', 'dot' => 'bg-[#3D6B52]'],
        'IN_TRANSIT', 'AMBER', 'WARNING', 'MEDIUM', 'DELAYED' => ['bg' => 'bg-[#FBF4EC] text-[#9A4E1C] border-[#B06A2B]/25', 'dot' => 'bg-[#B06A2B]'],
        'HIGH', 'ROSE', 'DANGER', 'EXCEPTION', 'CRITICAL' => ['bg-[#FAF0F0] text-[#9E3B3B] border-[#9E3B3B]/25', 'dot' => 'bg-[#9E3B3B]'],
        'BOOKED', 'PICKED_UP', 'TEAL', 'INFO', 'LOW' => ['bg-[#FAF8F4] text-[#4A4843] border-[#141413]/14', 'dot' => 'bg-[#6B6760]'],
        'CREATED', 'SLATE' => ['bg-[#FAF8F4] text-[#6B6760] border-[#141413]/12', 'dot' => 'bg-[#A8A29E]'],
        default => ['bg' => 'bg-[#FAF8F4] text-[#4A4843] border-[#141413]/12', 'dot' => 'bg-[#A8A29E]'],
    };

    $sizeClasses = match($size) {
        'xs' => 'px-2 py-0.5 text-[9px]',
        'md' => 'px-3 py-1 text-xs',
        default => 'px-2.5 py-0.5 text-[10px]',
    };
@endphp

<span {{ $attributes->merge(['class' => "rounded-full font-mono font-medium uppercase tracking-wider border inline-flex items-center gap-1.5 {$sizeClasses} {$style['bg']}"]) }}>
    <span class="w-1.5 h-1.5 rounded-full {{ $style['dot'] }}"></span>
    <span>{{ $slot }}</span>
</span>
