@props([
    'percentage' => 50,
    'origin' => __('Origin'),
    'destination' => __('Destination'),
    'current' => null,
    'eta' => null,
    'delayed' => false,
])

<div class="space-y-2 w-full">
    <div class="flex items-center justify-between text-[11px] text-[#6B6760] font-mono">
        <span>{{ __('From:') }} <strong class="font-medium text-[#141413]">{{ $origin }}</strong></span>
        @if($eta)
            <span class="{{ $delayed ? 'text-[#9A4E1C] font-medium' : 'text-[#3D6B52] font-medium' }}">{{ __('ETA:') }} {{ $eta }}</span>
        @endif
    </div>

    <div class="relative w-full h-2 rounded-full bg-[#EAE6DD] overflow-hidden">
        <div
            class="h-full rounded-full transition-all duration-500 {{ $delayed ? 'bg-[#B06A2B]' : 'bg-[#3D6B52]' }}"
            style="width: {{ max(5, min(100, $percentage)) }}%"
        ></div>
    </div>

    <div class="flex justify-between text-[10px] text-[#6B6760] font-mono">
        <span>{{ $origin }}</span>
        @if($current)
            <span class="text-[#9A4E1C] font-medium flex items-center gap-1">
                <span class="w-1.5 h-1.5 rounded-full bg-[#B06A2B]"></span>
                {{ $current }}
            </span>
        @endif
        <span>{{ $destination }}</span>
    </div>
</div>
