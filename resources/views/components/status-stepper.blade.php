@props([
    'status' => 'CREATED',
    'mode' => 'SEA',
    'compact' => false,
])

@php
    $currentStatus = $status;
    $transportMode = strtoupper((string) ($mode ?? 'SEA'));

    $stages = [
        'CREATED' => ['label' => \App\Models\Shipment::statusDisplayLabel('CREATED', $transportMode), 'icon' => '1'],
        'BOOKED' => ['label' => \App\Models\Shipment::statusDisplayLabel('BOOKED', $transportMode), 'icon' => '2'],
        'PICKED_UP' => ['label' => \App\Models\Shipment::statusDisplayLabel('PICKED_UP', $transportMode), 'icon' => '3'],
        'IN_TRANSIT' => ['label' => \App\Models\Shipment::statusDisplayLabel('IN_TRANSIT', $transportMode), 'icon' => '4'],
        'DELIVERED' => ['label' => \App\Models\Shipment::statusDisplayLabel('DELIVERED', $transportMode), 'icon' => '5'],
    ];

    $order = array_keys($stages);
    $currentIndex = array_search($currentStatus, $order);
    if ($currentIndex === false) $currentIndex = 0;
@endphp

@if($compact)
    <!-- Compact mini-stepper for tables / list items -->
    <div class="flex items-center space-x-1">
        @foreach($order as $idx => $st)
            <div
                title="{{ $stages[$st]['label'] }}"
                class="w-5 h-1.5 rounded-full {{ $idx <= $currentIndex ? ($st === 'DELIVERED' ? 'bg-[#3D6B52]' : 'bg-[#141413]') : 'bg-[#EAE6DD]' }}"
            ></div>
        @endforeach
    </div>
@else
    <!-- Full visual milestone stepper -->
    <div class="w-full py-4">
        <div class="grid grid-cols-5 relative">
            <div class="absolute top-4 left-6 right-6 h-0.5 bg-[#EAE6DD] -z-0">
                <div
                    class="h-full transition-all duration-500 {{ $currentStatus === 'DELIVERED' ? 'bg-[#3D6B52]' : 'bg-[#141413]' }}"
                    style="width: {{ ($currentIndex / 4) * 100 }}%"
                ></div>
            </div>

            @foreach($order as $idx => $st)
                @php
                    $isPassed = $idx < $currentIndex;
                    $isCurrent = $idx === $currentIndex;
                @endphp
                <div class="flex flex-col items-center text-center relative z-10 space-y-2">
                    <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-medium font-mono transition-colors duration-200 {{ $isCurrent ? 'bg-[#9A4E1C] text-[#F3F1EC]' : ($isPassed ? 'bg-[#141413] text-[#F3F1EC]' : 'bg-[#FAF8F4] border border-[#141413]/15 text-[#6B6760]') }}">
                        @if($isPassed || ($isCurrent && $st === 'DELIVERED'))
                            ✓
                        @else
                            {{ $stages[$st]['icon'] }}
                        @endif
                    </div>
                    <div class="hidden sm:block">
                        <span class="text-[11px] font-medium block leading-tight {{ $isCurrent ? 'text-[#9A4E1C]' : ($isPassed ? 'text-[#141413]' : 'text-[#6B6760]') }}">
                            {{ $stages[$st]['label'] }}
                        </span>
                        <span class="text-[9px] uppercase tracking-wider text-[#6B6760] font-mono">{{ $st }}</span>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endif
