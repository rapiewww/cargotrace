@props([
    'title' => null,
    'subtitle' => null,
    'action' => null,
    'padding' => 'p-6',
    'class' => '',
])

<div {{ $attributes->merge(['class' => "rounded-xl theme-card border {$padding} {$class} transition-colors duration-200"]) }}>
    @if($title || $action)
        <div class="flex items-center justify-between pb-4 mb-4 border-b theme-border">
            <div>
                @if($subtitle)
                    <span class="text-[11px] theme-text-muted font-medium block mb-0.5">{{ $subtitle }}</span>
                @endif
                <h3 class="font-display text-lg font-normal theme-heading tracking-[-0.01em]">{{ $title }}</h3>
            </div>
            @if($action)
                <div class="flex items-center space-x-2">
                    {{ $action }}
                </div>
            @endif
        </div>
    @endif
    {{ $slot }}
</div>
