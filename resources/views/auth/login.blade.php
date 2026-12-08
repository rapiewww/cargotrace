@extends('layouts.guest')
@section('has-locale-switcher', '1')
@section('auth-shell', '1')

@section('content')
<div class="w-full max-w-[24rem] space-y-8">
    <div class="space-y-2">
        <h1 class="font-display text-3xl sm:text-4xl font-normal tracking-[-0.02em] text-[#141413] leading-[1.12]">
            {{ __('Operations Sign In') }}
        </h1>
        <p class="text-sm text-[#4A4843] leading-relaxed">
            {{ __('Global multimodal freight by sea, air and road.') }}
        </p>
    </div>

    @if($errors->any())
        <div role="alert" class="p-3.5 rounded-lg bg-[#FEF2F2] border border-[#DC2626]/25 text-[#991B1B] text-xs font-medium flex items-start gap-2.5">
            <svg class="w-4 h-4 shrink-0 mt-0.5 text-[#DC2626]" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008M10.29 3.86l-8.48 14.7A1.5 1.5 0 003.11 21h17.78a1.5 1.5 0 001.3-2.44l-8.48-14.7a1.5 1.5 0 00-2.6 0z"/>
            </svg>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <form id="login-form" action="{{ route('login') }}" method="POST" class="space-y-5">
        @csrf

        <div class="space-y-1.5">
            <label for="email" class="block text-xs font-medium text-[#141413]">{{ __('Email Address') }}</label>
            <input
                type="email"
                id="email"
                name="email"
                autocomplete="email"
                value="{{ old('email') }}"
                required
                autofocus
                placeholder="name@cargotrace.test"
                class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg bg-white border border-[#141413]/15 text-[#141413] placeholder-[#6B6760] text-sm focus:outline-none focus:border-[#9A4E1C] transition-colors"
            >
        </div>

        <div class="space-y-1.5">
            <label for="password" class="block text-xs font-medium text-[#141413]">{{ __('Password') }}</label>
            <input
                type="password"
                id="password"
                name="password"
                autocomplete="current-password"
                required
                placeholder="••••••••"
                class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg bg-white border border-[#141413]/15 text-[#141413] placeholder-[#6B6760] text-sm focus:outline-none focus:border-[#9A4E1C] transition-colors"
            >
        </div>

        <div class="flex items-center justify-between">
            <label class="inline-flex items-center gap-2.5 min-h-[44px] text-xs text-[#4A4843] cursor-pointer">
                <input type="checkbox" name="remember" class="w-4 h-4 rounded border-[#141413]/25 accent-[#9A4E1C] focus:ring-2 focus:ring-[#9A4E1C]">
                <span>{{ __('Keep signed in') }}</span>
            </label>
        </div>

        <button
            type="submit"
            class="w-full min-h-[44px] py-3 px-5 rounded-full bg-[#141413] hover:bg-[#9A4E1C] active:scale-[0.99] text-[#F3F1EC] font-medium text-sm transition-colors flex items-center justify-center cursor-pointer"
        >
            {{ __('Sign In to Platform') }}
        </button>
    </form>

    <div class="pt-6 border-t border-[#141413]/12 text-xs text-[#4A4843]">
        {{ __("Don't have an enterprise account?") }}
        <a href="{{ route('register') }}" class="text-[#9A4E1C] hover:text-[#141413] underline underline-offset-4 decoration-[#9A4E1C]/40 font-medium ml-1 transition-colors">
            {{ __('Register here') }}
        </a>
    </div>
</div>
@endsection
