@props([
    'title',
    'badge' => null,
    'description' => null,
    'breadcrumbs' => [],
])

<div {{ $attributes->merge(['class' => 'flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b theme-border']) }}>
    <div>
        @if(count($breadcrumbs) > 0)
            <div class="flex items-center space-x-2 text-xs theme-text-muted mb-1.5 font-mono">
                @foreach($breadcrumbs as $label => $url)
                    @if($url)
                        <a href="{{ $url }}" class="hover:text-[#9A4E1C] transition-colors">{{ $label }}</a>
                        <span>&rarr;</span>
                    @else
                        <span class="text-[#9A4E1C]">{{ $label }}</span>
                    @endif
                @endforeach
            </div>
        @endif

        <div class="flex flex-wrap items-center gap-3">
            <h1 class="font-display text-2xl sm:text-3xl font-normal tracking-[-0.02em] theme-heading">{{ $title }}</h1>
            @if($badge)
                <span class="text-[11px] font-medium px-2.5 py-0.5 rounded-full bg-[#FAF8F4] text-[#4A4843] border border-[#141413]/12">
                    {{ $badge }}
                </span>
            @endif
        </div>

        @if($description)
            <p class="text-xs sm:text-sm theme-text-secondary mt-1.5 max-w-2xl leading-relaxed">{{ $description }}</p>
        @endif
    </div>

    @if($slot->isNotEmpty())
        <div class="flex items-center space-x-3 self-start sm:self-auto shrink-0">
            {{ $slot }}
        </div>
    @endif
</div>
