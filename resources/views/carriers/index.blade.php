@extends('layouts.app')

@section('content')
<div class="px-4 sm:px-6 lg:px-8 py-8 space-y-6 max-w-[1600px] mx-auto">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="font-display text-2xl sm:text-3xl font-normal tracking-[-0.02em] theme-heading">
                    {{ __('Freight Carriers') }}
                </h1>
                <span class="text-xs px-2.5 py-0.5 rounded-full bg-[#FAF8F4] text-[#4A4843] border border-[#141413]/14 font-mono">
                    {{ __(':count Carriers', ['count' => count($carriers)]) }}
                </span>
            </div>
            <p class="text-xs sm:text-sm theme-text-secondary mt-1">
                {{ __('Ocean shipping lines, air cargo carriers, and regional road hauliers operating across global multimodal trade lanes.') }}
            </p>
        </div>

        @if(auth()->user()->role === 'admin')
            <button type="button" onclick="document.getElementById('add-carrier-modal').classList.remove('hidden')" class="px-4 py-2 rounded-full bg-[#141413] hover:bg-[#9A4E1C] text-[#F3F1EC] font-medium text-xs inline-flex items-center gap-1.5 transition-colors cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                {{ __('Register Carrier') }}
            </button>
        @endif
    </div>

    @if($errors->any())
        <div role="alert" class="p-4 rounded-xl bg-[#FAF0F0] border border-[#9E3B3B]/25 text-[#9E3B3B] text-xs space-y-1">
            <div class="font-medium">{{ __('Please correct the following:') }}</div>
            <ul class="list-disc list-inside">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Carriers Grid Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @foreach($carriers as $c)
            <x-card class="flex flex-col justify-between space-y-4 hover:border-[#9A4E1C]/40 transition-colors">
                <div class="space-y-3">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <span class="text-xs font-mono font-medium text-[#9A4E1C] block">{{ $c->code }}</span>
                            <h3 class="font-display text-lg font-normal theme-heading tracking-[-0.015em] mt-0.5">{{ $c->name }}</h3>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-medium uppercase tracking-wider font-mono bg-[#FAF8F4] text-[#4A4843] border border-[#141413]/14 shrink-0">
                            {{ $c->mode }}
                        </span>
                    </div>

                    <div class="text-xs theme-text-primary space-y-1.5 pt-2 border-t theme-border">
                        <div class="flex justify-between gap-2">
                            <span class="theme-text-muted">{{ __('Headquarters:') }}</span>
                            <span class="font-medium theme-heading">{{ $c->headquarters_country ?? __('International') }}</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="theme-text-muted">{{ __('Contact:') }}</span>
                            <span class="theme-text-secondary font-mono">{{ $c->contact_email ?? 'ops@carrier.com' }}</span>
                        </div>
                        @if($c->website)
                            <div class="flex justify-between gap-2">
                                <span class="theme-text-muted">{{ __('Website:') }}</span>
                                <a href="{{ $c->website }}" target="_blank" rel="noopener noreferrer" class="text-[#9A4E1C] hover:underline font-mono truncate max-w-[180px]">{{ $c->website }}</a>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="pt-3 border-t theme-border flex items-center justify-between text-xs font-mono">
                    <span class="text-[11px] font-sans theme-text-muted font-medium">{{ __('Active Manifests') }}</span>
                    <span class="font-medium theme-heading text-sm">{{ __(':count Bookings', ['count' => $c->shipments_count ?? 0]) }}</span>
                </div>
            </x-card>
        @endforeach
    </div>
</div>

<!-- Add Carrier Modal -->
<div id="add-carrier-modal" role="dialog" aria-modal="true" aria-labelledby="add-carrier-modal-title" class="hidden fixed inset-0 z-50 bg-[#141413]/55 backdrop-blur-[2px] flex items-center justify-center p-4">
    <div class="theme-card border theme-border rounded-xl max-w-md w-full p-6 shadow-[0_16px_40px_-12px_rgba(20,20,19,0.22)] relative space-y-4">
        <div class="flex items-center justify-between border-b theme-border pb-3">
            <h3 id="add-carrier-modal-title" class="font-display text-lg font-normal theme-heading tracking-[-0.015em]">{{ __('Register Carrier Partner') }}</h3>
            <button type="button" onclick="document.getElementById('add-carrier-modal').classList.add('hidden')" class="theme-text-muted hover:theme-heading text-xl leading-none p-1 rounded-lg hover:bg-[#EAE6DD] transition-colors cursor-pointer" aria-label="{{ __('Close modal') }}">&times;</button>
        </div>

        <form action="{{ route('operations.carriers.store') }}" method="POST" class="space-y-4 text-xs">
            @csrf
            <div class="space-y-1.5">
                <label for="carrier-code" class="text-xs theme-text-secondary font-medium block">{{ __('Carrier Code (e.g. MAEU)') }} <span class="text-[#9A4E1C]">*</span></label>
                <input id="carrier-code" type="text" name="code" value="{{ old('code') }}" required placeholder="MAEU" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border font-mono uppercase focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
            </div>

            <div class="space-y-1.5">
                <label for="carrier-name" class="text-xs theme-text-secondary font-medium block">{{ __('Carrier Company Name') }} <span class="text-[#9A4E1C]">*</span></label>
                <input id="carrier-name" type="text" name="name" value="{{ old('name') }}" required placeholder="A.P. Moller - Maersk" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
            </div>

            <div class="space-y-1.5">
                <label for="carrier-mode" class="text-xs theme-text-secondary font-medium block">{{ __('Transport Mode') }} <span class="text-[#9A4E1C]">*</span></label>
                <select id="carrier-mode" name="mode" required class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none font-mono">
                    <option value="SEA" {{ old('mode', 'SEA') === 'SEA' ? 'selected' : '' }}>{{ __('SEA (Ocean Shipping)') }}</option>
                    <option value="AIR" {{ old('mode') === 'AIR' ? 'selected' : '' }}>{{ __('AIR (Air Cargo Freight)') }}</option>
                    <option value="ROAD" {{ old('mode') === 'ROAD' ? 'selected' : '' }}>{{ __('ROAD (Road Haulage)') }}</option>
                    <option value="LAND" {{ old('mode') === 'LAND' ? 'selected' : '' }}>{{ __('LAND (Rail / Intermodal)') }}</option>
                    <option value="MULTIMODAL" {{ old('mode') === 'MULTIMODAL' ? 'selected' : '' }}>MULTIMODAL</option>
                </select>
            </div>

            <div class="space-y-1.5">
                <label for="carrier-hq" class="text-xs theme-text-secondary font-medium block">{{ __('Headquarters Country') }}</label>
                <input id="carrier-hq" type="text" name="headquarters_country" value="{{ old('headquarters_country') }}" placeholder="Denmark" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
            </div>

            <div class="space-y-1.5">
                <label for="carrier-email" class="text-xs theme-text-secondary font-medium block">{{ __('Contact Email') }}</label>
                <input id="carrier-email" type="email" name="contact_email" value="{{ old('contact_email') }}" placeholder="operations@maersk.com" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
            </div>

            <div class="space-y-1.5">
                <label for="carrier-website" class="text-xs theme-text-secondary font-medium block">{{ __('Website URL') }}</label>
                <input id="carrier-website" type="url" name="website" value="{{ old('website') }}" placeholder="https://www.maersk.com" class="w-full px-3.5 py-2.5 rounded-lg theme-input border theme-border focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
            </div>

            <div class="pt-2 flex justify-end space-x-3">
                <button type="button" onclick="document.getElementById('add-carrier-modal').classList.add('hidden')" class="px-4 py-2 rounded-lg theme-text-secondary hover:theme-heading hover:bg-[#EAE6DD] border theme-border font-medium transition-colors cursor-pointer">
                    {{ __('Cancel') }}
                </button>
                <button type="submit" class="px-5 py-2 rounded-lg bg-[#141413] hover:bg-[#9A4E1C] text-[#F3F1EC] font-medium transition-colors cursor-pointer">
                    {{ __('Save Carrier') }}
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            document.getElementById('add-carrier-modal')?.classList.add('hidden');
        }
    });
</script>
@endpush
