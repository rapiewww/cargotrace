@extends('layouts.app')

@section('content')
<div class="px-4 sm:px-6 lg:px-8 py-8 space-y-8 max-w-[1600px] mx-auto">
    <!-- Header with Tracking Number and Status Badge -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b theme-border">
        <div>
            <div class="flex items-center space-x-2 text-xs theme-text-secondary mb-1.5 font-mono">
                <a href="{{ route('shipments.index') }}" class="hover:text-[#9A4E1C] transition-colors">{{ __('Shipments') }}</a>
                <span>&rarr;</span>
                <span class="text-[#9A4E1C] font-medium">{{ $shipment->tracking_number }}</span>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-2xl sm:text-3xl font-medium font-mono theme-heading tracking-[-0.02em]">{{ $shipment->tracking_number }}</h1>
                <x-mode-badge :mode="$shipment->transport_mode ?? 'SEA'" size="sm" />
                @php
                    $statusConfigs = [
                        'CREATED' => ['class' => 'bg-[#FAF8F4] text-[#4A4843] border-[#141413]/14', 'dot' => 'bg-[#8E897F]'],
                        'BOOKED' => ['class' => 'bg-[#EAE6DD]/70 text-[#141413] border-[#141413]/15', 'dot' => 'bg-[#4A4843]'],
                        'PICKED_UP' => ['class' => 'bg-[#FBF4EC] text-[#9A4E1C] border-[#B06A2B]/25', 'dot' => 'bg-[#B06A2B]'],
                        'IN_TRANSIT' => ['class' => 'bg-[#FBF4EC] text-[#9A4E1C] border-[#B06A2B]/25', 'dot' => 'bg-[#9A4E1C]'],
                        'DELIVERED' => ['class' => 'bg-[#EEF4F0] text-[#3D6B52] border-[#3D6B52]/20', 'dot' => 'bg-[#3D6B52]'],
                    ];
                    $cfg = $statusConfigs[$shipment->status] ?? ['class' => 'bg-[#FAF8F4] text-[#4A4843] border-[#141413]/14', 'dot' => 'bg-[#8E897F]'];
                @endphp
                <span class="px-3 py-1 rounded-full text-xs font-medium border uppercase tracking-wider inline-flex items-center gap-1.5 font-mono {{ $cfg['class'] }}">
                    <span class="w-1.5 h-1.5 rounded-full {{ $cfg['dot'] }}"></span>
                    {{ $shipment->status }}
                </span>
            </div>
        </div>

        <!-- Delay / Schedule Pill & Actions -->
        <div class="flex flex-wrap items-center gap-2 sm:gap-3">
            @if($shipment->is_delayed)
                <div class="px-3.5 py-1.5 rounded-full bg-[#FBF4EC] border border-[#B06A2B]/25 text-[#9A4E1C] text-xs flex items-center gap-2 font-mono">
                    <span class="w-2 h-2 rounded-full bg-[#B06A2B]"></span>
                    <span>{{ __('Delay:') }} <strong>+{{ (int)$shipment->delay_hours }}h</strong> ({{ $shipment->delay_severity }})</span>
                </div>
            @else
                <div class="px-3.5 py-1.5 rounded-full bg-[#EEF4F0] border border-[#3D6B52]/20 text-[#3D6B52] text-xs flex items-center gap-2 font-mono">
                    <span class="w-2 h-2 rounded-full bg-[#3D6B52]"></span>
                    <span>{{ __('On Schedule • Zero Delay') }}</span>
                </div>
            @endif

            @if(isset($freeTime) && $freeTime['has_arrived'])
                @if($freeTime['is_over_limit'])
                    <div class="px-3.5 py-1.5 rounded-full bg-[#FAF0F0] border border-[#9E3B3B]/25 text-[#9E3B3B] text-xs flex items-center gap-2 font-mono" title="{{ $freeTime['description'] }}">
                        <span class="w-2 h-2 rounded-full bg-[#9E3B3B]"></span>
                        <span>{{ $freeTime['badge_label'] }}</span>
                    </div>
                @else
                    <div class="px-3.5 py-1.5 rounded-full bg-[#FAF8F4] border border-[#141413]/14 text-[#4A4843] text-xs flex items-center gap-2 font-mono" title="{{ $freeTime['description'] }}">
                        <span class="w-2 h-2 rounded-full bg-[#8E897F]"></span>
                        <span>{{ $freeTime['badge_label'] }}</span>
                    </div>
                @endif
            @endif

            @if(in_array(auth()->user()->role, ['admin', 'operator']))
                <a href="{{ route('shipments.edit', $shipment) }}" class="px-3.5 py-1.5 rounded-lg theme-card-elevated hover:bg-[#EAE6DD] border theme-border theme-heading text-xs font-medium inline-flex items-center gap-1.5 transition-colors">
                    <svg class="w-3.5 h-3.5 text-[#9A4E1C]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    {{ __('Edit Shipment') }}
                </a>
            @endif

            @if(auth()->user()->role === 'admin')
                <form action="{{ route('shipments.destroy', $shipment) }}" method="POST" onsubmit="return confirm(@js(__('Are you sure you want to delete this shipment?')));">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="p-2 rounded-lg text-[#9E3B3B] hover:bg-[#FAF0F0] border border-[#9E3B3B]/20 transition-colors cursor-pointer" title="{{ __('Delete Shipment') }}" aria-label="{{ __('Delete Shipment') }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    </button>
                </form>
            @endif
        </div>
    </div>

    <!-- Full Visual Lifecycle Stepper -->
    <x-card class="space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2 pb-2">
            <span class="text-xs theme-text-secondary font-medium block">{{ __('Transit Progression') }}</span>
            <span class="text-xs font-mono theme-text-secondary">{{ __('Current Phase:') }} <strong class="theme-heading font-medium">{{ $shipment->status_display_label }} ({{ $shipment->status }})</strong></span>
        </div>
        <x-status-stepper :status="$shipment->status" :mode="$shipment->transport_mode ?? 'SEA'" :compact="false" />
    </x-card>

    <!-- Main Grid: Left Route Map & Actions / Right Timeline & Milestones -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        <!-- Left Column: Map & Route Details (7 cols) -->
        <div class="lg:col-span-7 space-y-6">
            <!-- Interactive Deep Obsidian Leaflet Route Map -->
            <div class="rounded-xl overflow-hidden border border-[#141413]/15 bg-[#141413] text-[#F3F1EC]">
                <div id="shipment-route-map" class="w-full h-80 sm:h-96 z-10"></div>
                <div class="px-4 py-2.5 flex flex-wrap items-center justify-between gap-2 text-[11px] text-[#B5B0A6] font-mono border-t border-[#F3F1EC]/10">
                    <span class="truncate">{{ $shipment->originLocation->short_name ?? __('Origin') }} ({{ $shipment->originLocation->display_code ?? 'ORIG' }}) &rarr; {{ $shipment->destinationLocation->short_name ?? __('Destination') }} ({{ $shipment->destinationLocation->display_code ?? 'DEST' }}) &bull; {{ $shipment->cargo_type }}</span>
                    <span class="text-[#8E897F]">{{ __('Milestone Geodesic Plot') }}</span>
                </div>
            </div>

            <!-- Multimodal Reference Block -->
            <x-card class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b theme-border">
                    <div class="flex items-center gap-2">
                        <span class="text-xs theme-heading font-medium block">{{ __('Consignment Reference') }}</span>
                        <x-mode-badge :mode="$shipment->transport_mode ?? 'SEA'" size="xs" />
                    </div>
                    <span class="text-xs font-mono theme-text-secondary font-medium">{{ __('Carrier:') }} {{ $shipment->carrier?->name }} ({{ $shipment->carrier?->code }})</span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs font-mono">
                    @if(($shipment->transport_mode ?? 'SEA') === 'SEA')
                        <div class="p-3 rounded-lg theme-card-elevated border theme-border">
                            <span class="text-[11px] font-sans theme-text-muted font-medium block">{{ __('Container') }}</span>
                            <span class="font-medium text-[#9A4E1C] text-sm mt-0.5 block">{{ $shipment->formatted_container_number ?? $shipment->container_number ?? __('Not assigned') }}</span>
                        </div>
                        <div class="p-3 rounded-lg theme-card-elevated border theme-border">
                            <span class="text-[11px] font-sans theme-text-muted font-medium block">{{ __('Bill of Lading (B/L)') }}</span>
                            <span class="font-medium theme-heading text-sm mt-0.5 block">{{ $shipment->bill_of_lading_number ?? $shipment->reference_number ?? __('Pending issuance') }}</span>
                        </div>
                        <div class="p-3 rounded-lg theme-card-elevated border theme-border">
                            <span class="text-[11px] font-sans theme-text-muted font-medium block">{{ __('Vessel / Voyage Reference') }}</span>
                            <span class="font-medium theme-heading text-sm mt-0.5 block">{{ $shipment->reference_number ?? __('Direct Sea Leg') }}</span>
                        </div>
                    @elseif(($shipment->transport_mode ?? 'SEA') === 'AIR')
                        <div class="p-3 rounded-lg theme-card-elevated border theme-border">
                            <span class="text-[11px] font-sans theme-text-muted font-medium block">{{ __('Air Waybill (AWB)') }}</span>
                            <span class="font-medium text-[#9A4E1C] text-sm mt-0.5 block">{{ $shipment->formatted_awb_number ?? $shipment->awb_number ?? __('Not assigned') }}</span>
                        </div>
                        <div class="p-3 rounded-lg theme-card-elevated border theme-border">
                            <span class="text-[11px] font-sans theme-text-muted font-medium block">{{ __('Flight / Booking Reference') }}</span>
                            <span class="font-medium theme-heading text-sm mt-0.5 block">{{ $shipment->reference_number ?? __('Flight Scheduled') }}</span>
                        </div>
                        <div class="p-3 rounded-lg theme-card-elevated border theme-border">
                            <span class="text-[11px] font-sans theme-text-muted font-medium block">{{ __('Cargo Type & Handling') }}</span>
                            <span class="font-medium theme-heading text-sm mt-0.5 block">{{ $shipment->cargo_type }} &bull; {{ __('Priority Air') }}</span>
                        </div>
                    @elseif(($shipment->transport_mode ?? 'SEA') === 'ROAD')
                        <div class="p-3 rounded-lg theme-card-elevated border theme-border">
                            <span class="text-[11px] font-sans theme-text-muted font-medium block">{{ __('Vehicle License Plate') }}</span>
                            <span class="font-medium text-[#9A4E1C] text-sm mt-0.5 block">{{ $shipment->vehicle_plate ?? __('Not assigned') }}</span>
                        </div>
                        <div class="p-3 rounded-lg theme-card-elevated border theme-border">
                            <span class="text-[11px] font-sans theme-text-muted font-medium block">{{ __('CMR / Consignment Note') }}</span>
                            <span class="font-medium theme-heading text-sm mt-0.5 block">{{ $shipment->cmr_number ?? __('Pending') }}</span>
                        </div>
                        <div class="p-3 rounded-lg theme-card-elevated border theme-border">
                            <span class="text-[11px] font-sans theme-text-muted font-medium block">{{ __('Road Consignment Ref') }}</span>
                            <span class="font-medium theme-heading text-sm mt-0.5 block">{{ $shipment->reference_number ?? __('Regional Haul') }}</span>
                        </div>
                    @endif
                </div>
            </x-card>

            <!-- Route Summary & Delay Analysis Panel -->
            <x-card class="space-y-4">
                <span class="text-xs theme-heading font-medium block">{{ __('Schedule & Delay Analysis') }}</span>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs font-mono">
                    <div class="p-3 rounded-lg theme-card-elevated border theme-border">
                        <span class="text-[11px] font-sans theme-text-muted font-medium block">{{ __('Departure') }}</span>
                        <span class="font-medium theme-heading mt-0.5 block">{{ $shipment->expected_departure_at?->format('M d, H:i') ?? __('N/A') }}</span>
                    </div>
                    <div class="p-3 rounded-lg theme-card-elevated border theme-border">
                        <span class="text-[11px] font-sans theme-text-muted font-medium block">{{ __('Expected ETA') }}</span>
                        <span class="font-medium theme-heading mt-0.5 block">{{ $shipment->expected_arrival_at?->format('M d, H:i') ?? __('N/A') }}</span>
                    </div>
                    <div class="p-3 rounded-lg theme-card-elevated border theme-border">
                        <span class="text-[11px] font-sans theme-text-muted font-medium block">{{ __('Estimated Arrival') }}</span>
                        <span class="font-medium mt-0.5 block {{ $shipment->is_delayed ? 'text-[#9A4E1C]' : 'text-[#3D6B52]' }}">
                            {{ $shipment->estimated_arrival_at?->format('M d, H:i') ?? __('On Track') }}
                        </span>
                    </div>
                    <div class="p-3 rounded-lg theme-card-elevated border theme-border">
                        <span class="text-[11px] font-sans theme-text-muted font-medium block">{{ __('Actual Arrival') }}</span>
                        <span class="font-medium theme-heading mt-0.5 block">{{ $shipment->actual_arrival_at?->format('M d, H:i') ?? __('In Transit') }}</span>
                    </div>
                </div>

                @if($shipment->is_delayed)
                    <div class="p-3.5 rounded-lg bg-[#FBF4EC] border border-[#B06A2B]/25 text-xs text-[#141413] space-y-1">
                        <div class="font-medium text-[#9A4E1C] flex items-center gap-1.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#B06A2B]"></span>
                            <span>{{ __('Delay Reason Recorded') }}</span>
                        </div>
                        <p class="text-[11px] theme-text-secondary">{{ $shipment->delay_reason ?? __('Adverse berth/transit weather condition.') }}</p>
                    </div>
                @endif

                @if(isset($freeTime) && $freeTime['has_arrived'])
                    <div class="p-3.5 rounded-lg {{ $freeTime['is_over_limit'] ? 'bg-[#FAF0F0] border border-[#9E3B3B]/25' : 'bg-[#FAF8F4] border border-[#141413]/14' }} text-xs space-y-1.5 font-sans">
                        <div class="flex items-center justify-between font-mono">
                            <span class="font-medium flex items-center gap-1.5 {{ $freeTime['is_over_limit'] ? 'text-[#9E3B3B]' : 'text-[#141413]' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $freeTime['is_over_limit'] ? 'bg-[#9E3B3B]' : 'bg-[#8E897F]' }}"></span>
                                <span>{{ __('Terminal Free Time') }}</span>
                            </span>
                            <span class="font-medium uppercase text-[10px] {{ $freeTime['is_over_limit'] ? 'text-[#9E3B3B]' : 'text-[#4A4843]' }}">
                                {{ $freeTime['badge_label'] }}
                            </span>
                        </div>
                        <p class="text-[11px] theme-text-secondary leading-relaxed font-sans">
                            {{ $freeTime['description'] }} {{ __('Dwell allowance: :days calendar days (arrival :arrival • deadline :deadline).', ['days' => $freeTime['free_days_allowed'], 'arrival' => $freeTime['arrival_at']?->format('M d, Y H:i'), 'deadline' => $freeTime['free_time_ends_at']?->format('M d, Y')]) }}
                        </p>
                    </div>
                @endif
            </x-card>

            <!-- Location Weather at Latest Location (Context only, not a delay prediction) -->
            @if(isset($locationWeather) && $locationWeather && isset($latestLocation) && $latestLocation)
                <x-card class="space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-2 border-b theme-border">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-xs font-medium theme-heading block">
                                    {{ __('Location weather at latest :facility', ['facility' => __($latestLocation->facility_kind_label)]) }}
                                </span>
                                <span class="text-[11px] px-2 py-0.5 rounded-full bg-[#FAF8F4] theme-text-secondary border theme-border font-medium">
                                    {{ __('context only, not a delay prediction') }}
                                </span>
                            </div>
                            <h3 class="font-display text-base font-normal theme-heading mt-0.5">
                                {{ $latestLocation->name }} <span class="font-mono text-xs theme-text-muted">({{ $latestLocation->display_code }})</span>
                            </h3>
                        </div>
                        <div class="flex items-center gap-2 self-start sm:self-auto">
                            <x-data-source-badge :source="$locationWeather['data_source'] ?? 'live'" />
                            @if(isset($locationWeather['recorded_at']) && $locationWeather['recorded_at'])
                                <span class="text-[11px] theme-text-muted font-mono">
                                    {{ __('Updated :time', ['time' => \Carbon\Carbon::parse($locationWeather['recorded_at'])->format('M d, H:i')]) }}
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                        <div class="p-3 rounded-lg theme-card-elevated border theme-border">
                            <span class="text-[11px] theme-text-muted font-medium block">{{ __('Temperature') }}</span>
                            <span class="text-base font-medium font-mono theme-heading tabular-nums">{{ $locationWeather['temperature_c'] }}°C</span>
                            <span class="text-xs text-[#9A4E1C] block truncate">{{ $locationWeather['condition'] }}</span>
                        </div>
                        <div class="p-3 rounded-lg theme-card-elevated border theme-border">
                            <span class="text-[11px] theme-text-muted font-medium block">{{ __('Wind speed') }}</span>
                            <span class="text-base font-medium font-mono theme-heading tabular-nums">{{ $locationWeather['wind_kph'] }} km/h</span>
                            @if($latestLocation->isSeaport() && $beaufortScale)
                                <span class="text-xs theme-text-secondary block">{{ __('Force :force', ['force' => $beaufortScale['force'] ?? 1]) }} &bull; {{ $beaufortScale['desc'] ?? 'Breeze' }}</span>
                            @else
                                <span class="text-xs theme-text-secondary block">{{ __('Humidity:') }} {{ $locationWeather['humidity'] ?? '-' }}%</span>
                            @endif
                        </div>
                        @if($latestLocation->isSeaport())
                            <div class="p-3 rounded-lg theme-card-elevated border theme-border">
                                <span class="text-[11px] theme-text-muted font-medium block">{{ __('Wave height') }}</span>
                                @if(!empty($locationMarine['has_marine_data']) && $locationMarine['wave_height'] !== null)
                                    <span class="text-base font-medium font-mono theme-heading tabular-nums">{{ number_format($locationMarine['wave_height'], 2) }} m</span>
                                    <span class="text-xs theme-text-secondary block">{{ __('Period:') }} {{ $locationMarine['wave_period'] ?? __('N/A') }}s</span>
                                @else
                                    <span class="text-xs font-medium theme-text-secondary block pt-1">{{ __('No marine data') }}</span>
                                @endif
                            </div>
                            <div class="p-3 rounded-lg theme-card-elevated border theme-border">
                                <span class="text-[11px] theme-text-muted font-medium block"><span class="sr-only">{{ __('STS Crane Advisory') }}</span>{{ __('Crane advisory') }}</span>
                                <span class="text-xs font-medium font-mono block pt-1
                                    {{ ($craneAdvisory['color'] ?? '') === 'emerald' ? 'text-[#3D6B52]' : (($craneAdvisory['color'] ?? '') === 'amber' ? 'text-[#9A4E1C]' : 'text-[#9E3B3B]') }}">
                                    {{ $craneAdvisory['status'] ?? __('Full Clearance') }}
                                </span>
                                <span class="text-[10px] theme-text-muted block">{{ __('Rule-based') }}</span>
                            </div>
                        @else
                            <div class="p-3 rounded-lg theme-card-elevated border theme-border">
                                <span class="text-[11px] theme-text-muted font-medium block">{{ __('Rain') }}</span>
                                <span class="text-base font-medium font-mono theme-heading tabular-nums">{{ number_format((float) ($locationWeather['rain_mm'] ?? 0), 1) }} mm</span>
                                <span class="text-xs theme-text-secondary block">{{ __('Current precipitation') }}</span>
                            </div>
                            <div class="p-3 rounded-lg theme-card-elevated border theme-border">
                                <span class="text-[11px] theme-text-muted font-medium block">{{ __('Visibility') }}</span>
                                @if(isset($locationWeather['visibility_km']) && $locationWeather['visibility_km'] !== null)
                                    <span class="text-base font-medium font-mono theme-heading tabular-nums">{{ $locationWeather['visibility_km'] }} km</span>
                                    <span class="text-xs theme-text-secondary block">{{ $locationWeather['visibility_km'] >= 10 ? __('Clear') : __('Reduced') }}</span>
                                @else
                                    <span class="text-xs font-medium theme-text-secondary block pt-1">{{ __('Not reported') }}</span>
                                @endif
                            </div>
                        @endif
                    </div>
                </x-card>
            @endif

            <!-- Manifest Cargo Items -->
            <x-card class="space-y-4">
                <div class="flex items-center justify-between pb-3 border-b theme-border">
                    <span class="text-xs font-medium theme-heading block">{{ __('Manifest Items (:count)', ['count' => count($shipment->items)]) }}</span>
                    <span class="text-xs font-mono theme-text-secondary">{{ __('Total:') }} {{ $shipment->items->sum('quantity') }} {{ __('pkgs') }}</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b theme-border theme-text-muted uppercase text-[10px] font-mono">
                                <th class="pb-2 pr-3">{{ __('Description') }}</th>
                                <th class="pb-2 px-3">{{ strtoupper($shipment->transport_mode ?? 'SEA') === 'SEA' ? __('Container / SKU') : __('Item SKU') }}</th>
                                <th class="pb-2 px-3 text-right">{{ __('Qty') }}</th>
                                <th class="pb-2 px-3 text-right">{{ __('Weight (KG)') }}</th>
                                <th class="pb-2 pl-3 text-right">{{ __('Volume (CBM)') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y theme-border font-mono tabular-nums">
                            @forelse($shipment->items as $item)
                                <tr class="hover:bg-[#FAF8F4] transition-colors">
                                    <td class="py-2.5 pr-3 font-sans font-medium theme-heading">{{ $item->description }}</td>
                                    <td class="py-2.5 px-3 theme-text-secondary font-mono whitespace-nowrap">
                                        @if(strtoupper($shipment->transport_mode ?? 'SEA') === 'SEA' && ($item->container_number || \App\Support\Iso6346::isValid((string) $item->sku)))
                                            <span class="text-[#9A4E1C] font-medium">{{ $item->formatted_container_number }}</span>
                                        @else
                                            <span>{{ $item->sku ?? '-' }}</span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 px-3 text-right theme-text-primary whitespace-nowrap">{{ $item->quantity }}</td>
                                    <td class="py-2.5 px-3 text-right theme-text-primary whitespace-nowrap">{{ number_format($item->weight_kg, 1) }}</td>
                                    <td class="py-2.5 pl-3 text-right theme-text-primary whitespace-nowrap">{{ number_format($item->volume_cbm, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-4 text-center font-sans theme-text-muted">{{ __('No specific line items recorded.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-card>

            <!-- Commercial Billing & Settlement -->
            @php
                $activeInvoice = $shipment->invoices->firstWhere('status', 'PAID')
                    ?? $shipment->invoices->firstWhere('status', 'ISSUED');
            @endphp
            <x-card class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b theme-border">
                    <span class="text-xs font-medium theme-heading block">{{ __('Commercial Billing & Settlement') }}</span>
                    @if($activeInvoice)
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-mono font-medium uppercase border {{ $activeInvoice->status === 'PAID' ? 'bg-[#EEF4F0] text-[#3D6B52] border-[#3D6B52]/20' : 'bg-[#FBF4EC] text-[#9A4E1C] border-[#B06A2B]/25' }}">
                            {{ $activeInvoice->status }}
                        </span>
                    @else
                        <span class="text-[11px] font-mono theme-text-muted">{{ __('No active invoice') }}</span>
                    @endif
                </div>

                @if($activeInvoice)
                    @php
                        $invDecimals = strtoupper($activeInvoice->currency_code) === 'IDR' ? 0 : 2;
                    @endphp
                    <div class="p-3.5 rounded-lg theme-card-elevated border theme-border flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                        <div class="space-y-0.5">
                            <span class="font-mono font-medium text-[#9A4E1C] block">{{ $activeInvoice->invoice_number }}</span>
                            <span class="theme-text-secondary block">
                                {{ $activeInvoice->status === 'PAID' ? __('Settled via :gw (:ref)', ['gw' => $activeInvoice->paid_gateway, 'ref' => $activeInvoice->receipt_number]) : __('Due :date', ['date' => $activeInvoice->due_date?->format('d M Y')]) }}
                            </span>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-mono text-sm font-medium theme-heading tabular-nums mr-2">
                                {{ number_format((float) $activeInvoice->total_amount, $invDecimals) }} {{ $activeInvoice->currency_code }}
                            </span>
                            <a href="{{ route('invoices.show', $activeInvoice) }}" class="px-3.5 py-2 rounded-lg bg-[#141413] hover:bg-[#9A4E1C] text-[#F3F1EC] font-medium text-xs transition-colors">
                                {{ $activeInvoice->status === 'ISSUED' && auth()->user()->isCustomer() ? __('Pay Invoice') : __('View Invoice') }}
                            </a>
                            <a href="{{ route('invoices.pdf', $activeInvoice) }}" class="px-3 py-2 rounded-lg theme-card-elevated hover:bg-[#EAE6DD] border theme-border theme-heading text-xs font-medium transition-colors">
                                {{ __('PDF') }}
                            </a>
                        </div>
                    </div>
                @elseif(in_array(auth()->user()->role, ['admin', 'operator']))
                    <form action="{{ route('shipments.invoices.store', $shipment) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                        @csrf
                        <select name="currency_code" class="px-3 py-2 rounded-lg theme-input border theme-border font-mono focus:border-[#9A4E1C] focus:outline-none" aria-label="{{ __('Invoice Currency') }}">
                            <option value="USD" {{ ($shipment->customer?->preferred_currency ?? $shipment->currency_code) === 'USD' ? 'selected' : '' }}>USD (Stripe / Midtrans)</option>
                            <option value="IDR" {{ ($shipment->customer?->preferred_currency ?? $shipment->currency_code) === 'IDR' ? 'selected' : '' }}>IDR (Midtrans / Stripe)</option>
                            <option value="EUR" {{ ($shipment->customer?->preferred_currency ?? $shipment->currency_code) === 'EUR' ? 'selected' : '' }}>EUR (Stripe / Midtrans)</option>
                        </select>
                        <select name="incoterms" class="px-3 py-2 rounded-lg theme-input border theme-border font-mono focus:border-[#9A4E1C] focus:outline-none" aria-label="{{ __('Incoterms') }}">
                            <option value="FOB">FOB</option>
                            <option value="CIF">CIF</option>
                            <option value="EXW">EXW</option>
                            <option value="DDP">DDP</option>
                        </select>
                        <button type="submit" class="py-2 px-4 rounded-lg bg-[#141413] hover:bg-[#9A4E1C] text-[#F3F1EC] font-medium text-xs transition-colors cursor-pointer">
                            {{ __('Generate Commercial Invoice') }}
                        </button>
                    </form>
                @else
                    <p class="text-xs theme-text-muted">{{ __('Commercial invoice will appear here once issued by operations.') }}</p>
                @endif
            </x-card>

            <!-- Active Exceptions Section -->
            @if(count($shipment->exceptions) > 0)
                <x-card class="space-y-3">
                    <div class="flex items-center justify-between pb-3 border-b theme-border">
                        <span class="text-xs text-[#9E3B3B] font-medium block">{{ __('Incident Reports & Holds') }}</span>
                        <span class="text-xs font-mono text-[#9E3B3B]">{{ __(':count Logged', ['count' => count($shipment->exceptions)]) }}</span>
                    </div>

                    <div class="space-y-3">
                        @foreach($shipment->exceptions as $ex)
                            <div class="p-3.5 rounded-lg bg-[#FAF0F0] border border-[#9E3B3B]/20 text-xs space-y-1.5">
                                <div class="flex items-center justify-between">
                                    <span class="font-medium text-[#9E3B3B] font-mono">{{ $ex->exception_code }}</span>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-medium uppercase font-mono border {{ $ex->status === 'RESOLVED' ? 'bg-[#EEF4F0] text-[#3D6B52] border-[#3D6B52]/20' : 'bg-white text-[#9E3B3B] border-[#9E3B3B]/25' }}">
                                        {{ $ex->status }} &bull; {{ $ex->severity }}
                                    </span>
                                </div>
                                <p class="theme-text-secondary text-[11px]">{{ $ex->description }}</p>
                                <div class="flex items-center justify-between text-[10px] theme-text-muted pt-1 font-mono">
                                    <span>{{ __('Detected:') }} {{ $ex->detected_at?->diffForHumans() }}</span>
                                    @if(in_array(auth()->user()->role, ['admin', 'operator']) && $ex->status !== 'RESOLVED')
                                        <form action="{{ route('operations.exceptions.update', $ex) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="RESOLVED">
                                            <input type="hidden" name="resolution_notes" value="Resolved via Shipment Detail view">
                                            <button type="submit" class="text-[#9A4E1C] hover:underline font-medium cursor-pointer">{{ __('Mark Resolved') }} &rarr;</button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </x-card>
            @endif

            <!-- Related Freight News Corridor Intelligence -->
            @if(!empty($relatedNews))
                <x-card class="space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b theme-border">
                        <div>
                            <span class="text-xs text-[#9A4E1C] font-medium block">{{ __('Corridor Intelligence') }}</span>
                            <h3 class="font-display text-lg font-normal theme-heading">{{ __('Related Freight News') }}</h3>
                        </div>
                        <a href="{{ route('news.index') }}" class="text-xs font-mono text-[#141413] hover:text-[#9A4E1C] transition-colors">{{ __('All News') }} &rarr;</a>
                    </div>

                    <div class="space-y-3">
                        @foreach($relatedNews as $rn)
                            <div class="p-3 rounded-lg theme-card-elevated border theme-border flex items-center gap-3 group">
                                <img
                                    src="{{ $rn['thumbnail'] ?? asset('images/news-placeholder.svg') }}"
                                    alt=""
                                    class="w-16 h-12 rounded-md object-cover flex-shrink-0 bg-[#EAE6DD]"
                                    loading="lazy"
                                    referrerpolicy="no-referrer"
                                    onerror="this.onerror=null;this.src='{{ asset('images/news-placeholder.svg') }}';"
                                >
                                <div class="min-w-0 flex-1 space-y-1">
                                    <div class="flex items-center justify-between text-[10px] font-mono">
                                        <span class="text-[#9A4E1C] font-medium uppercase truncate max-w-[120px]">{{ $rn['source'] ?? 'Freight Wire' }}</span>
                                        <span class="theme-text-muted">{{ \Carbon\Carbon::parse($rn['published_at'])->diffForHumans(null, true) }}</span>
                                    </div>
                                    <a href="{{ $rn['url'] ?? '#' }}" target="_blank" rel="noopener noreferrer" class="text-xs font-medium theme-heading group-hover:text-[#9A4E1C] transition-colors line-clamp-2 block leading-snug">
                                        {{ $rn['headline'] }}
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </x-card>
            @endif
        </div>

        <!-- Right Column: Tracking Checkpoints Timeline & Operator Tools (5 cols) -->
        <div class="lg:col-span-5 space-y-6">
            <!-- Tracking Events Timeline (Assertion: Tracking Checkpoints) -->
            <x-card class="space-y-4">
                <div class="flex items-center justify-between pb-3 border-b theme-border">
                    <div>
                        <span class="text-xs theme-text-muted font-medium block">{{ __('Milestone Ledger') }}</span>
                        <h3 class="font-display text-lg font-normal theme-heading">{{ __('Tracking Checkpoints') }}</h3>
                    </div>
                    <span class="text-xs font-mono text-[#9A4E1C]">{{ __(':count Events', ['count' => count($shipment->trackingEvents)]) }}</span>
                </div>

                <!-- Timeline List -->
                <div class="relative pl-6 space-y-6 before:absolute before:left-2 before:top-2 before:bottom-2 before:w-px before:bg-[#141413]/15">
                    @forelse($shipment->trackingEvents->sortByDesc('event_time') as $evt)
                        <div class="relative">
                            <!-- Bullet -->
                            <div class="absolute -left-[22px] top-1.5 w-2.5 h-2.5 rounded-full border-2 border-white {{ $loop->first ? 'bg-[#9A4E1C]' : 'bg-[#8E897F]' }}"></div>

                            <div class="space-y-1">
                                <div class="flex items-center justify-between text-xs font-mono">
                                    <span class="font-medium theme-heading">{{ $evt->status }}</span>
                                    <span class="theme-text-muted text-[11px]">{{ $evt->event_time?->format('M d, H:i') }}</span>
                                </div>

                                <div class="text-xs theme-text-secondary font-sans">
                                    {{ $evt->description }}
                                </div>

                                <div class="flex items-center justify-between text-[11px] theme-text-muted font-mono pt-1">
                                    <span class="text-[#9A4E1C]">@ {{ $evt->location->name ?? __('Transit waypoint') }}@if($evt->location) ({{ $evt->location->display_code }})@endif</span>
                                    @if($evt->weather_snapshot)
                                        <span class="theme-text-muted">{{ $evt->weather_snapshot['temperature_c'] ?? '' }}°C {{ $evt->weather_snapshot['condition'] ?? '' }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="py-6 text-center theme-text-muted text-xs">
                            {{ __('No milestone checkpoints recorded yet.') }}
                        </div>
                    @endforelse
                </div>

                <!-- Operator Action: Record New Checkpoint -->
                @if(in_array(auth()->user()->role, ['admin', 'operator']))
                    <div class="pt-4 border-t theme-border space-y-3">
                        <span class="text-xs theme-heading font-medium block">{{ __('Record New Checkpoint') }}</span>
                        <form action="{{ route('shipments.add-tracking', $shipment) }}" method="POST" class="space-y-3">
                            @csrf
                            <div class="grid grid-cols-2 gap-2 text-xs">
                                <select name="status" required class="px-3 py-2 rounded-lg theme-input border theme-border font-mono text-xs focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
                                    @foreach(['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'] as $sOpt)
                                        <option value="{{ $sOpt }}" {{ $shipment->status === $sOpt ? 'selected' : '' }}>{{ $sOpt }}</option>
                                    @endforeach
                                </select>
                                <select name="location_id" required class="px-3 py-2 rounded-lg theme-input border theme-border text-xs focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
                                    @foreach($locations as $loc)
                                        <option value="{{ $loc->id }}" {{ $shipment->current_location_id == $loc->id ? 'selected' : '' }}>
                                            {{ $loc->name }} ({{ $loc->display_code }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <input type="text" name="description" placeholder="{{ __('Checkpoint remark (e.g. Cleared customs gate 3)') }}" required class="w-full px-3 py-2 rounded-lg theme-input border theme-border text-xs focus:border-[#9A4E1C] focus:ring-1 focus:ring-[#9A4E1C]/30 focus:outline-none">
                            <button type="submit" class="w-full py-2.5 rounded-lg bg-[#141413] hover:bg-[#9A4E1C] text-[#F3F1EC] font-medium text-xs transition-colors cursor-pointer">
                                {{ __('Add Checkpoint & Evaluate ETA') }}
                            </button>
                        </form>
                    </div>
                @endif
            </x-card>

            <!-- Operator Action: Log Exception / Incident -->
            @if(in_array(auth()->user()->role, ['admin', 'operator']))
                @php
                    $shipMode = strtoupper($shipment->transport_mode ?? 'SEA');
                    $allowedExceptions = match($shipMode) {
                        'AIR' => [
                            'CUSTOMS_HOLD' => __('Customs hold'),
                            'WEATHER_DELAY' => __('Weather delay'),
                            'PORT_CONGESTION' => __('Airport congestion / Ramp hold'),
                            'DAMAGED' => __('Damaged cargo'),
                            'MISROUTED' => __('Misrouted cargo'),
                            'DOCUMENTATION_ISSUE' => __('Documentation issue'),
                            'FLIGHT_OFFLOAD' => __('Flight offload'),
                        ],
                        'ROAD' => [
                            'CUSTOMS_HOLD' => __('Customs hold'),
                            'WEATHER_DELAY' => __('Weather delay'),
                            'PORT_CONGESTION' => __('Border / Terminal congestion'),
                            'DAMAGED' => __('Damaged cargo'),
                            'MISROUTED' => __('Misrouted cargo'),
                            'DOCUMENTATION_ISSUE' => __('Documentation issue'),
                            'BORDER_QUEUE' => __('Border crossing queue'),
                            'VEHICLE_BREAKDOWN' => __('Vehicle mechanical breakdown'),
                        ],
                        default => [
                            'CUSTOMS_HOLD' => __('Customs hold'),
                            'WEATHER_DELAY' => __('Weather delay'),
                            'PORT_CONGESTION' => __('Seaport congestion / Berth delay'),
                            'DAMAGED' => __('Damaged cargo'),
                            'MISROUTED' => __('Misrouted cargo'),
                            'DOCUMENTATION_ISSUE' => __('Documentation issue'),
                        ],
                    };
                @endphp
                <x-card class="space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs text-[#9E3B3B] font-medium block">{{ __('Log Exception Incident') }}</span>
                        <span class="text-[11px] theme-text-muted font-mono">{{ __(':mode Mode Allowed Types', ['mode' => $shipMode]) }}</span>
                    </div>
                    <form action="{{ route('shipments.report-exception', $shipment) }}" method="POST" class="space-y-3">
                        @csrf
                        <div class="grid grid-cols-2 gap-2 text-xs">
                            <select name="exception_code" required class="px-3 py-2 rounded-lg theme-input border theme-border font-mono text-xs focus:border-[#9E3B3B] focus:ring-1 focus:ring-[#9E3B3B]/30 focus:outline-none">
                                @foreach($allowedExceptions as $code => $label)
                                    <option value="{{ $code }}">{{ $code }} ({{ $label }})</option>
                                @endforeach
                            </select>
                            <select name="severity" required class="px-3 py-2 rounded-lg theme-input border theme-border font-mono text-xs focus:border-[#9E3B3B] focus:ring-1 focus:ring-[#9E3B3B]/30 focus:outline-none">
                                <option value="LOW">LOW</option>
                                <option value="MEDIUM">MEDIUM</option>
                                <option value="HIGH">HIGH</option>
                                <option value="CRITICAL">CRITICAL</option>
                            </select>
                        </div>
                        <input type="text" name="title" placeholder="{{ __('Incident Title (e.g. Flight delay / Berth congestion)') }}" required class="w-full px-3 py-2 rounded-lg theme-input border theme-border text-xs focus:border-[#9E3B3B] focus:ring-1 focus:ring-[#9E3B3B]/30 focus:outline-none">
                        <textarea name="description" rows="2" placeholder="{{ __('Full incident context and impact...') }}" class="w-full px-3 py-2 rounded-lg theme-input border theme-border text-xs focus:border-[#9E3B3B] focus:ring-1 focus:ring-[#9E3B3B]/30 focus:outline-none"></textarea>
                        <button type="submit" class="w-full py-2.5 rounded-lg bg-[#9E3B3B] hover:bg-[#842F2F] text-[#F3F1EC] font-medium text-xs transition-colors cursor-pointer">
                            {{ __('Record Incident Notice') }}
                        </button>
                    </form>
                </x-card>
            @endif
        </div>
    </div>
</div>

{{-- Route Map Payload --}}
@php
    $routeMapPayload = [
        'id' => $shipment->id,
        'tracking_number' => $shipment->tracking_number,
        'status' => $shipment->status,
        'transport_mode' => $shipment->transport_mode ?? 'SEA',
        'is_delayed' => (bool) $shipment->is_delayed,
        'originLocation' => [
            'name' => $shipment->originLocation->name,
            'short_name' => $shipment->originLocation->short_name,
            'code' => $shipment->originLocation->display_code,
            'code_type' => $shipment->originLocation->code_type_label,
            'unlocode' => $shipment->originLocation->display_code,
            'latitude' => $shipment->originLocation->latitude,
            'longitude' => $shipment->originLocation->longitude,
        ],
        'destinationLocation' => [
            'name' => $shipment->destinationLocation->name,
            'short_name' => $shipment->destinationLocation->short_name,
            'code' => $shipment->destinationLocation->display_code,
            'code_type' => $shipment->destinationLocation->code_type_label,
            'unlocode' => $shipment->destinationLocation->display_code,
            'latitude' => $shipment->destinationLocation->latitude,
            'longitude' => $shipment->destinationLocation->longitude,
        ],
        'currentLocation' => $shipment->currentLocation ? [
            'id' => $shipment->currentLocation->id,
            'name' => $shipment->currentLocation->name,
            'short_name' => $shipment->currentLocation->short_name,
            'code' => $shipment->currentLocation->display_code,
            'code_type' => $shipment->currentLocation->code_type_label,
            'unlocode' => $shipment->currentLocation->display_code,
            'latitude' => $shipment->currentLocation->latitude,
            'longitude' => $shipment->currentLocation->longitude,
        ] : null,
    ];
@endphp
<script>
    window.__CARGOTRACE__ = {
        routeMap: {
            containerId: 'shipment-route-map',
            shipment: @json($routeMapPayload)
        }
    };
</script>
@endsection
