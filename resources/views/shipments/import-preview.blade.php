@extends('layouts.app')

@section('content')
<div class="px-4 sm:px-6 lg:px-8 py-8 space-y-6 max-w-[1600px] mx-auto">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="font-display text-2xl sm:text-3xl font-normal tracking-[-0.02em] theme-heading">
                    {{ __('Import preview and verification') }}
                </h1>
                <span class="text-xs px-2.5 py-0.5 rounded-full bg-[#FAF8F4] text-[#4A4843] border border-[#141413]/14 font-mono">
                    {{ __(':valid of :total valid', ['valid' => $results['valid_count'], 'total' => $results['total_rows']]) }}
                </span>
            </div>
            <p class="text-xs sm:text-sm theme-text-secondary mt-1">
                {{ __('Review parsed consignment data and validation results before committing records to the database.') }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('shipments.import.index') }}" class="px-4 py-2 rounded-full theme-card-elevated theme-text-secondary hover:theme-heading hover:bg-[#EAE6DD] border theme-border text-xs font-medium transition-colors">
                {{ __('Upload different file') }}
            </a>
            @if($results['valid_count'] > 0)
                <form action="{{ route('shipments.import.confirm') }}" method="POST">
                    @csrf
                    <button type="submit" class="px-5 py-2 rounded-full bg-[#141413] hover:bg-[#9A4E1C] text-[#F3F1EC] font-medium text-xs inline-flex items-center gap-2 transition-colors cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        {{ $results['valid_count'] === 1 ? __('Confirm and import :count shipment', ['count' => $results['valid_count']]) : __('Confirm and import :count shipments', ['count' => $results['valid_count']]) }}
                    </button>
                </form>
            @endif
        </div>
    </div>

    <!-- Summary Metrics Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <x-card class="p-4 sm:p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-medium theme-text-secondary">{{ __('Total evaluated') }}</p>
                    <p class="font-display text-2xl sm:text-3xl font-normal theme-heading tabular-nums mt-1">{{ $results['total_rows'] }}</p>
                </div>
                <div class="w-10 h-10 rounded-lg theme-card-elevated border theme-border flex items-center justify-center text-[#4A4843]">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </div>
            </div>
            <p class="text-[11px] theme-text-secondary mt-2">{{ __('Manifest records in uploaded CSV.') }}</p>
        </x-card>

        <x-card class="p-4 sm:p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-medium text-[#3D6B52]">{{ __('Ready to import') }}</p>
                    <p class="font-display text-2xl sm:text-3xl font-normal text-[#3D6B52] tabular-nums mt-1">{{ $results['valid_count'] }}</p>
                </div>
                <div class="w-10 h-10 rounded-lg bg-[#EEF4F0] border border-[#3D6B52]/20 flex items-center justify-center text-[#3D6B52]">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                </div>
            </div>
            <p class="text-[11px] theme-text-secondary mt-2">{{ __('Passed all ISO 6346 and relational checks.') }}</p>
        </x-card>

        <x-card class="p-4 sm:p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-medium text-[#9E3B3B]">{{ __('Omitted with errors') }}</p>
                    <p class="font-display text-2xl sm:text-3xl font-normal text-[#9E3B3B] tabular-nums mt-1">{{ $results['invalid_count'] }}</p>
                </div>
                <div class="w-10 h-10 rounded-lg bg-[#FAF0F0] border border-[#9E3B3B]/25 flex items-center justify-center text-[#9E3B3B]">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </div>
            </div>
            <p class="text-[11px] theme-text-secondary mt-2">{{ __('Will be excluded from the database transaction.') }}</p>
        </x-card>
    </div>

    <!-- Valid Rows Section -->
    @if($results['valid_count'] > 0)
        <div class="space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="font-display text-lg font-normal theme-heading flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#3D6B52]"></span>
                    {{ __('Verified rows ready to commit (:count)', ['count' => $results['valid_count']]) }}
                </h2>
                <span class="text-xs font-mono theme-text-muted">{{ __('Transaction scope: 1 atomic commit') }}</span>
            </div>

            <x-card :padded="false" class="overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs font-mono">
                        <thead class="theme-card-elevated theme-text-muted uppercase tracking-wider text-[10px] border-b theme-border font-sans font-semibold">
                            <tr>
                                <th class="py-3 px-4">{{ __('Line') }}</th>
                                <th class="py-3 px-4">{{ __('Container ID') }}</th>
                                <th class="py-3 px-4">{{ __('Tracking number') }}</th>
                                <th class="py-3 px-4">{{ __('Shipping line') }}</th>
                                <th class="py-3 px-4">{{ __('Corridor lane') }}</th>
                                <th class="py-3 px-4">{{ __('Cargo type') }}</th>
                                <th class="py-3 px-4">{{ __('Departure') }} &rarr; {{ __('Arrival') }}</th>
                                <th class="py-3 px-4 text-right">{{ __('Declared value') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y theme-border">
                            @foreach($results['valid_rows'] as $row)
                                <tr class="hover:bg-[#FAF8F4] transition-colors">
                                    <td class="py-3.5 px-4 theme-text-muted">
                                        #{{ $row['row_number'] }}
                                    </td>
                                    <td class="py-3.5 px-4 font-medium text-[#9A4E1C]">
                                        {{ $row['container_number'] ?? __('Auto-assigned') }}
                                    </td>
                                    <td class="py-3.5 px-4 theme-text-secondary">
                                        {{ $row['tracking_number'] ?? __('Auto-generated') }}
                                    </td>
                                    <td class="py-3.5 px-4 font-sans theme-text-primary">
                                        {{ $row['carrier_name'] }}
                                        <span class="font-mono text-[10px] theme-text-muted block">{{ $row['carrier_code'] }}</span>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="flex items-center gap-1.5 font-medium theme-text-primary">
                                            <span>{{ $row['origin_unlocode'] }}</span>
                                            <span class="text-[#9A4E1C]">&rarr;</span>
                                            <span>{{ $row['destination_unlocode'] }}</span>
                                        </div>
                                        <span class="text-[10px] theme-text-muted block font-sans truncate max-w-xs">
                                            {{ $row['origin_name'] }} {{ __('to') }} {{ $row['destination_name'] }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 font-sans">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-medium border theme-border theme-card-elevated">
                                            {{ $row['cargo_type'] }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 theme-text-secondary whitespace-nowrap text-[11px] tabular-nums">
                                        <div>{{ substr($row['expected_departure_at'], 0, 10) }}</div>
                                        <div class="theme-text-muted">{{ substr($row['expected_arrival_at'], 0, 10) }}</div>
                                    </td>
                                    <td class="py-3.5 px-4 text-right font-medium theme-text-primary tabular-nums">
                                        {{ number_format($row['declared_value'], 2) }} {{ $row['currency_code'] }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-card>
        </div>
    @else
        <div class="p-6 rounded-xl theme-card-elevated border theme-border text-center space-y-2">
            <p class="font-display text-base font-normal theme-heading">{{ __('No valid rows to commit') }}</p>
            <p class="text-xs theme-text-secondary">{{ __('All rows in the uploaded CSV contained validation errors. Please correct the flagged issues below and try again.') }}</p>
        </div>
    @endif

    <!-- Invalid Rows Section -->
    @if($results['invalid_count'] > 0)
        <div class="space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="font-display text-lg font-normal text-[#9E3B3B] flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#9E3B3B]"></span>
                    {{ __('Flagged rows with validation errors (:count)', ['count' => $results['invalid_count']]) }}
                </h2>
                <span class="text-xs theme-text-muted">{{ __('Excluded from transaction') }}</span>
            </div>

            <x-card :padded="false" class="overflow-hidden border-[#9E3B3B]/25">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs font-mono">
                        <thead class="bg-[#FAF0F0] text-[#9E3B3B] uppercase tracking-wider text-[10px] border-b border-[#9E3B3B]/20 font-sans font-semibold">
                            <tr>
                                <th class="py-3 px-4 w-16">{{ __('Line') }}</th>
                                <th class="py-3 px-4 w-64">{{ __('Manifest reference') }}</th>
                                <th class="py-3 px-4">{{ __('Validation failures') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y theme-border">
                            @foreach($results['invalid_rows'] as $invalid)
                                <tr class="hover:bg-[#FAF0F0]/50 transition-colors">
                                    <td class="py-3.5 px-4 font-medium text-[#9E3B3B]">
                                        #{{ $invalid['row_number'] }}
                                    </td>
                                    <td class="py-3.5 px-4 theme-text-secondary font-sans text-xs space-y-1">
                                        <div class="font-mono text-[11px] theme-heading">
                                            {{ $invalid['data']['container_number'] ?? ($invalid['data']['tracking_number'] ?? __('Row :num', ['num' => $invalid['row_number']])) }}
                                        </div>
                                        <div class="text-[11px] theme-text-muted font-mono">
                                            {{ __('Carrier:') }} {{ $invalid['data']['carrier_code'] ?? ($invalid['data']['carrier'] ?? __('N/A')) }} |
                                            {{ __('Lane:') }} {{ $invalid['data']['origin_unlocode'] ?? ($invalid['data']['origin'] ?? __('N/A')) }} &rarr; {{ $invalid['data']['destination_unlocode'] ?? ($invalid['data']['destination'] ?? __('N/A')) }}
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4 space-y-1">
                                        @foreach($invalid['errors'] as $msg)
                                            <div class="text-[11px] text-[#9E3B3B] flex items-start gap-1.5 font-sans">
                                                <span class="text-[#9E3B3B] font-medium shrink-0">&bull;</span>
                                                <span>{{ $msg }}</span>
                                            </div>
                                        @endforeach
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-card>
        </div>
    @endif

    <!-- Footer Controls -->
    <div class="flex items-center justify-between pt-4 border-t theme-border">
        <a href="{{ route('shipments.import.index') }}" class="px-4 py-2 rounded-full theme-card-elevated theme-text-secondary hover:theme-heading hover:bg-[#EAE6DD] border theme-border text-xs font-medium transition-colors">
            {{ __('Cancel and start over') }}
        </a>

        @if($results['valid_count'] > 0)
            <form action="{{ route('shipments.import.confirm') }}" method="POST">
                @csrf
                <button type="submit" class="px-5 py-2 rounded-full bg-[#141413] hover:bg-[#9A4E1C] text-[#F3F1EC] font-medium text-xs inline-flex items-center gap-2 transition-colors cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    {{ $results['valid_count'] === 1 ? __('Confirm and import :count shipment', ['count' => $results['valid_count']]) : __('Confirm and import :count shipments', ['count' => $results['valid_count']]) }}
                </button>
            </form>
        @endif
    </div>
</div>
@endsection
