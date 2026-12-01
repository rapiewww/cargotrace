@props(['size' => 'md'])

@php
    $currentLocale = app()->getLocale();
    $heightClass = $size === 'sm' ? 'h-7 text-[11px]' : 'h-8 text-[11px]';
@endphp

<div
    role="group"
    aria-label="{{ __('Language switcher') }}"
    {{ $attributes->merge(['class' => "inline-flex items-center p-0.5 rounded-full bg-[#EAE6DD]/85 border border-[#141413]/12 {$heightClass} transition-colors duration-200 shrink-0"]) }}
>
    <a
        href="{{ route('locale.switch', 'en') }}"
        lang="en"
        hreflang="en"
        @if($currentLocale === 'en') aria-current="true" @endif
        aria-label="{{ __('Switch language to English') }}"
        title="{{ __('English') }}"
        class="h-full px-2 sm:px-2.5 inline-flex items-center justify-center rounded-full font-mono font-medium tracking-wide transition-colors duration-150 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#9A4E1C] {{ $currentLocale === 'en' ? 'bg-[#141413] text-[#F3F1EC]' : 'text-[#4A4843] hover:text-[#141413]' }}"
    >
        EN
    </a>
    <a
        href="{{ route('locale.switch', 'id') }}"
        lang="id"
        hreflang="id"
        @if($currentLocale === 'id') aria-current="true" @endif
        aria-label="{{ __('Switch language to Indonesian') }}"
        title="{{ __('Indonesian') }}"
        class="h-full px-2 sm:px-2.5 inline-flex items-center justify-center rounded-full font-mono font-medium tracking-wide transition-colors duration-150 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#9A4E1C] {{ $currentLocale === 'id' ? 'bg-[#141413] text-[#F3F1EC]' : 'text-[#4A4843] hover:text-[#141413]' }}"
    >
        ID
    </a>
</div>
