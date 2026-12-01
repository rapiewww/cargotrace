@props([
    'title' => 'No records found',
    'message' => 'Try refining your search or filters.',
    'action' => null,
])

<div {{ $attributes->merge(['class' => 'py-16 px-6 text-center flex flex-col items-center justify-center space-y-3']) }}>
    <div class="w-12 h-12 rounded-xl theme-card-elevated border theme-border flex items-center justify-center theme-text-muted">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
        </svg>
    </div>
    <div class="space-y-1">
        <h4 class="font-display text-base font-normal theme-heading">{{ __($title) }}</h4>
        <p class="text-xs theme-text-secondary max-w-sm">{{ __($message) }}</p>
    </div>
    @if($action)
        <div class="pt-2">
            {{ $action }}
        </div>
    @endif
</div>

