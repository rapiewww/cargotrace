@props([
    'id',
    'title',
    'maxWidth' => 'max-w-lg',
])

<div
    id="{{ $id }}"
    class="hidden fixed inset-0 z-50 bg-[#141413]/55 backdrop-blur-[2px] flex items-center justify-center p-4 overflow-y-auto"
    aria-labelledby="{{ $id }}-title"
    role="dialog"
    aria-modal="true"
>
    <div class="relative w-full {{ $maxWidth }} rounded-xl theme-card border theme-border p-6 sm:p-7 shadow-[0_16px_40px_-12px_rgba(20,20,19,0.22)] space-y-5 my-8">
        <div class="flex items-center justify-between pb-3 border-b theme-border">
            <h3 id="{{ $id }}-title" class="font-display text-lg font-normal theme-heading tracking-[-0.015em]">{{ $title }}</h3>
            <button
                type="button"
                onclick="document.getElementById('{{ $id }}').classList.add('hidden')"
                class="theme-text-muted hover:theme-heading text-xl leading-none p-1 rounded-lg hover:bg-[#EAE6DD] transition-colors cursor-pointer"
                aria-label="{{ __('Close modal') }}"
            >&times;</button>
        </div>

        <div>
            {{ $slot }}
        </div>
    </div>
</div>

