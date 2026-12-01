@extends('layouts.guest')
@section('has-locale-switcher', '1')

@section('content')
<div class="relative min-h-screen bg-[#F3F1EC] text-[#141413] font-sans overflow-x-hidden selection:bg-[#9A4E1C] selection:text-[#F3F1EC]">
    <!-- Editorial Single-Row Header (Warm Stone, Quiet Chrome, No Theme Toggle) -->
    <header class="sticky top-0 z-50 bg-[#F3F1EC]/95 backdrop-blur-sm border-b border-[#141413]/10">
        <div class="max-w-[1200px] mx-auto px-4 sm:px-8">
            <div class="flex items-center justify-between h-16 sm:h-20 gap-3">
                <!-- Brand -->
                <a href="{{ route('welcome') }}" class="flex items-center gap-2.5 group min-w-0">
                    <x-brand-logo size="sm" variant="ink" />
                    <div class="min-w-0 flex items-center gap-2.5">
                        <span class="font-display text-lg sm:text-xl font-medium tracking-[-0.02em] text-[#141413] whitespace-nowrap">{{ config('app.name', 'Nusa Freight') }}</span>
                        <span class="hidden sm:inline-block text-[11px] px-2 py-0.5 rounded-md bg-[#EAE6DD] text-[#9A4E1C] font-mono">{{ __('Public Track') }}</span>
                    </div>
                </a>

                <!-- Nav & Actions -->
                <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                    <a href="{{ route('welcome') }}" class="hidden md:inline-block text-xs font-medium text-[#4A4843] hover:text-[#141413] transition-colors whitespace-nowrap">
                        &larr; {{ __('Back to Home') }}
                    </a>

                    <x-locale-switcher size="sm" />

                    @auth
                        <a href="{{ route('dashboard') }}" class="min-h-[38px] inline-flex items-center px-4 py-2 rounded-full text-xs font-medium text-[#F3F1EC] bg-[#141413] hover:bg-[#9A4E1C] transition-colors whitespace-nowrap">
                            {{ __('Back to Dashboard') }}
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="min-h-[38px] inline-flex items-center px-4 py-2 rounded-full text-xs font-medium text-[#F3F1EC] bg-[#141413] hover:bg-[#9A4E1C] transition-colors whitespace-nowrap">
                            {{ __('Sign In / Portal') }}
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="max-w-5xl mx-auto px-4 sm:px-8 py-10 sm:py-12 space-y-8">
        <!-- Shipment Card Header -->
        <div class="p-6 sm:p-8 rounded-2xl bg-white border border-[#141413]/12 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4 pb-6 border-b border-[#141413]/10">
                <div class="space-y-2">
                    <span class="text-xs font-mono text-[#9A4E1C] block">
                        {{ $shipment->carrier->name ?? __('Carrier Fleet') }} ({{ $shipment->carrier->code ?? 'LINE' }})
                    </span>
                    <h1 class="font-display text-3xl sm:text-4xl font-normal font-mono text-[#141413] tracking-[-0.02em]">
                        {{ $shipment->tracking_number }}
                    </h1>
                    <div class="text-xs font-mono text-[#4A4843] flex flex-wrap items-center gap-x-3 gap-y-1">
                        @foreach($shipment->formatted_reference_parts as $part)
                            <span><span class="text-[#6B6760]">{{ __($part['label']) }}:</span> {{ __($part['value']) }}</span>
                        @endforeach
                    </div>
                    <div class="text-xs text-[#4A4843] flex flex-wrap items-center gap-2 pt-1 font-mono">
                        <span>{{ $shipment->originLocation->name }} ({{ $shipment->originLocation->display_code }})</span>
                        <span class="text-[#9A4E1C]">&rarr;</span>
                        <span>{{ $shipment->destinationLocation->name }} ({{ $shipment->destinationLocation->display_code }})</span>
                    </div>
                </div>

                <div class="flex flex-col items-start sm:items-end gap-2">
                    <span class="px-3 py-1 rounded-full text-xs font-mono font-medium uppercase tracking-wider border {{ $shipment->status === 'DELIVERED' ? 'bg-emerald-50 text-[#15803D] border-[#15803D]/25' : 'bg-[#FAF8F4] text-[#9A4E1C] border-[#9A4E1C]/25' }}">
                        {{ $shipment->status_display_label }}
                    </span>

                    @if($shipment->is_delayed)
                        <span class="text-xs font-mono text-[#B45309] flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-[#D97706]"></span>
                            {{ __('Variance: +:hours h Delay', ['hours' => $shipment->delay_hours]) }}
                        </span>
                    @else
                        <span class="text-xs font-mono text-[#15803D] flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-[#15803D]"></span>
                            {{ __('On Schedule') }}
                        </span>
                    @endif

                    @if(isset($freeTime) && $freeTime['has_arrived'])
                        @if($freeTime['is_over_limit'])
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-mono font-medium uppercase bg-[#FEF2F2] text-[#B91C1C] border border-[#DC2626]/25">
                                {{ $freeTime['badge_label'] }}
                            </span>
                        @else
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-mono font-medium uppercase bg-[#FAF8F4] text-[#4A4843] border border-[#141413]/15">
                                {{ $freeTime['badge_label'] }}
                            </span>
                        @endif
                    @endif
                </div>
            </div>

            <!-- Stepper -->
            <div class="space-y-3">
                <span class="text-xs font-medium text-[#6B6760] block">{{ __('Transit Progression') }}</span>
                <x-status-stepper :status="$shipment->status" :mode="$shipment->transport_mode ?? 'SEA'" :compact="false" />
            </div>

            <!-- Dates / ETA Grid (Hairline cells) -->
            <div class="grid grid-cols-1 sm:grid-cols-3 border-t border-[#141413]/10 pt-5 gap-4 text-xs font-mono">
                <div class="p-3.5 rounded-lg bg-[#FAF8F4] border border-[#141413]/10 space-y-1">
                    <span class="text-[11px] text-[#6B6760] font-sans block">{{ __('Expected Departure') }}</span>
                    <span class="font-medium text-[#141413] block">{{ $shipment->expected_departure_at?->format('M d, Y H:i') ?? __('TBD') }}</span>
                </div>
                <div class="p-3.5 rounded-lg bg-[#FAF8F4] border border-[#141413]/10 space-y-1">
                    <span class="text-[11px] text-[#6B6760] font-sans block">{{ __('Estimated Arrival (ETA)') }}</span>
                    <span class="font-medium block {{ $shipment->is_delayed ? 'text-[#B45309]' : 'text-[#15803D]' }}">
                        {{ $shipment->estimated_arrival_at?->format('M d, Y H:i') ?? __('On Schedule') }}
                    </span>
                </div>
                <div class="p-3.5 rounded-lg bg-[#FAF8F4] border border-[#141413]/10 space-y-1">
                    <span class="text-[11px] text-[#6B6760] font-sans block">{{ __('Transport Mode') }}</span>
                    <span class="font-medium text-[#141413] block">{{ $shipment->cargo_type }} &bull; {{ $shipment->transport_mode ?? $shipment->carrier->mode ?? 'SEA' }}</span>
                </div>
            </div>
        </div>

        <!-- Deep Obsidian Interactive Map Container -->
        <div class="rounded-2xl overflow-hidden border border-[#141413]/15 bg-[#141413] text-[#F3F1EC]">
            <div id="public-tracking-map" class="w-full h-80 sm:h-96"></div>
            <div class="px-4 py-2.5 flex flex-wrap items-center justify-between gap-2 text-[11px] text-[#B5B0A6] font-mono border-t border-[#F3F1EC]/10">
                <span>{{ $shipment->originLocation->short_name }} {{ __('to') }} {{ $shipment->destinationLocation->short_name }} ({{ $shipment->originLocation->display_code }} &rarr; {{ $shipment->destinationLocation->display_code }})</span>
                <span class="text-[#8E897F]">{{ __('Milestone Geodesic Plot') }}</span>
            </div>
        </div>

        <!-- Milestones Checkpoints Timeline -->
        <div class="p-6 sm:p-8 rounded-2xl bg-white border border-[#141413]/12 space-y-6">
            <div class="flex flex-wrap items-end justify-between gap-2 pb-4 border-b border-[#141413]/10">
                <div>
                    <span class="text-xs text-[#6B6760] block">{{ __('Checkpoint Ledger') }}</span>
                    <h2 class="font-display text-2xl font-normal text-[#141413]">{{ __('Verified Route Milestones') }}</h2>
                </div>
                <span class="text-xs font-mono text-[#9A4E1C]">{{ __(':count Checkpoints', ['count' => count($shipment->trackingEvents)]) }}</span>
            </div>

            <div class="relative pl-6 space-y-6 before:absolute before:left-2 before:top-2 before:bottom-2 before:w-px before:bg-[#141413]/15">
                @forelse($shipment->trackingEvents as $evt)
                    <div class="relative">
                        <div class="absolute -left-[22px] top-1.5 w-2.5 h-2.5 rounded-full border-2 border-white {{ $loop->first ? 'bg-[#9A4E1C]' : 'bg-[#A8A29E]' }}"></div>
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center justify-between gap-2 text-xs font-mono">
                                <span class="font-medium text-[#141413]">{{ $evt->status }}</span>
                                <span class="text-[#6B6760]">{{ $evt->event_time?->format('M d, Y H:i') }}</span>
                            </div>
                            <p class="text-xs text-[#4A4843]">{{ $evt->description }}</p>
                            <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-[#6B6760] font-mono pt-0.5">
                                <span class="text-[#9A4E1C]">@ {{ $evt->location->name ?? __('Transit waypoint') }}@if($evt->location) ({{ $evt->location->display_code }})@endif</span>
                                @if($evt->weather_snapshot)
                                    <span class="inline-flex items-center gap-1 text-[#4A4843]"><x-mode-icon mode="THERMOMETER" class="w-3.5 h-3.5 text-[#6B6760]" /> {{ $evt->weather_snapshot['temperature_c'] ?? '' }}°C {{ $evt->weather_snapshot['condition'] ?? '' }}</span>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-8 text-[#6B6760] text-xs">
                        {{ __('No milestone events recorded yet for this shipment.') }}
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Quick Track Another Shipment Box -->
        <div class="p-6 rounded-2xl bg-[#FAF8F4] border border-[#141413]/12 text-center space-y-3">
            <span class="text-xs text-[#4A4843] block">{{ __('Need to track another shipment or reference?') }}</span>
            <form
                action="javascript:void(0);"
                onsubmit="if(window.handlePublicTrack){window.handlePublicTrack();}else{var q=document.getElementById('public-track-input').value.trim();if(q){window.location.href='/track/'+encodeURIComponent(q);}}"
                class="max-w-md mx-auto flex flex-col sm:flex-row items-stretch sm:items-center gap-2"
            >
                <label for="public-track-input" class="sr-only">{{ __('Enter tracking number...') }}</label>
                <input type="text" id="public-track-input" placeholder="{{ __('Enter tracking number...') }}" class="flex-1 min-h-[44px] px-4 py-2 rounded-lg bg-white border border-[#141413]/15 text-[#141413] placeholder-[#6B6760] font-mono text-xs focus:border-[#9A4E1C] focus:outline-none">
                <button type="submit" class="min-h-[44px] px-5 py-2 rounded-lg bg-[#141413] hover:bg-[#9A4E1C] text-[#F3F1EC] font-medium text-xs transition-colors cursor-pointer whitespace-nowrap">
                    {{ __('Track') }}
                </button>
            </form>
            <p id="public-track-error" role="alert" class="hidden text-xs text-[#B91C1C]">
                {{ __('Enter a tracking number, container ID, or AWB to look up a consignment.') }}
            </p>
        </div>
    </main>

    <!-- Footer -->
    <footer class="border-t border-[#141413]/10 py-8 text-xs text-[#6B6760] text-center bg-[#F3F1EC]">
        <div class="max-w-5xl mx-auto px-4 space-y-2">
            <div class="text-[#141413] font-medium">&copy; {{ date('Y') }} {{ config('app.name', 'Nusa Freight') }} &bull; {{ __('Public Shipment Visibility') }}</div>
            <p class="text-[11px] text-[#6B6760]">
                {{ __('Non-sensitive checkpoint view. Shipper identity, cargo value, and commercial invoices are restricted to authenticated consignees.') }}
            </p>
        </div>
    </footer>
</div>

{{-- Route Map Payload --}}
<script>
    window.__CARGOTRACE__ = {
        routeMap: {
            containerId: 'public-tracking-map',
            shipment: @json($mapPayload)
        }
    };
</script>
@endsection
