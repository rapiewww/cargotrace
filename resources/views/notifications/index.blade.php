@extends('layouts.app')

@section('content')
<div class="px-4 sm:px-6 lg:px-8 py-8 space-y-6 max-w-4xl mx-auto">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="font-display text-2xl sm:text-3xl font-normal tracking-[-0.02em] theme-heading">
                    {{ __('Notifications and alerts') }}
                </h1>
                @if($unreadCount > 0)
                    <span class="text-xs px-2.5 py-0.5 rounded-full bg-[#FBF4EC] text-[#9A4E1C] border border-[#B06A2B]/25 font-mono">
                        {{ __(':count unread', ['count' => $unreadCount]) }}
                    </span>
                @endif
            </div>
            <p class="text-xs sm:text-sm theme-text-secondary mt-1">
                {{ __('Event dispatch alerts, ETA delay adjustments, and shipment exception reports.') }}
            </p>
        </div>

        <div class="flex items-center space-x-3">
            @if($unreadCount > 0)
                <form action="{{ route('notifications.read-all') }}" method="POST">
                    @csrf
                    <button type="submit" class="px-4 py-2 rounded-full theme-card-elevated border theme-border hover:bg-[#EAE6DD] text-[#141413] text-xs font-medium transition-colors cursor-pointer">
                        {{ __('Mark all as read') }}
                    </button>
                </form>
            @endif
        </div>
    </div>

    <!-- Filter Pills -->
    <div class="flex items-center space-x-2 text-xs font-medium">
        <a href="{{ route('notifications.index') }}" class="px-3.5 py-1.5 rounded-full border transition-colors {{ !request('filter') ? 'bg-[#141413] text-[#F3F1EC] border-[#141413]' : 'theme-card-elevated theme-text-secondary theme-border hover:theme-heading' }}">
            {{ __('All notifications') }}
        </a>
        <a href="{{ route('notifications.index', ['filter' => 'unread']) }}" class="px-3.5 py-1.5 rounded-full border transition-colors {{ request('filter') === 'unread' ? 'bg-[#141413] text-[#F3F1EC] border-[#141413]' : 'theme-card-elevated theme-text-secondary theme-border hover:theme-heading' }}">
            {{ __('Unread only (:count)', ['count' => $unreadCount]) }}
        </a>
    </div>

    <!-- Notification List -->
    <x-card :padded="false" class="divide-y theme-border">
        @forelse($notifications as $notif)
            <div class="p-4 sm:p-5 flex items-start justify-between gap-4 transition-colors hover:bg-[#FAF8F4] {{ is_null($notif->read_at) ? 'bg-[#FAF8F4]' : '' }}">
                <div class="flex items-start space-x-3.5">
                    @php
                        $iconClass = match($notif->type) {
                            'SHIPMENT_DELAY_ALERT' => 'bg-[#FBF4EC] text-[#9A4E1C] border-[#B06A2B]/25',
                            'EXCEPTION_DETECTED' => 'bg-[#FAF0F0] text-[#9E3B3B] border-[#9E3B3B]/25',
                            default => 'bg-[#EAE6DD]/70 text-[#4A4843] border-[#141413]/14',
                        };
                    @endphp
                    <div class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0 border {{ $iconClass }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                    </div>

                    <div class="space-y-1">
                        <div class="flex items-center gap-2">
                            <h3 class="text-sm font-medium theme-heading">{{ $notif->title }}</h3>
                            @if(is_null($notif->read_at))
                                <span class="w-2 h-2 rounded-full bg-[#B06A2B]"></span>
                            @endif
                        </div>
                        <p class="text-xs theme-text-secondary leading-relaxed">{{ $notif->message }}</p>
                        <div class="flex flex-wrap items-center gap-3 pt-1 text-[11px] font-mono theme-text-muted">
                            <span>{{ $notif->created_at?->diffForHumans() }}</span>
                            @if($notif->shipment)
                                <a href="{{ route('shipments.show', $notif->shipment) }}" class="text-[#9A4E1C] hover:underline">
                                    {{ __('Tracking no.:') }} {{ $notif->shipment->tracking_number }} &rarr;
                                </a>
                            @endif
                        </div>
                    </div>
                </div>

                @if(is_null($notif->read_at))
                    <form action="{{ route('notifications.read', $notif) }}" method="POST">
                        @csrf
                        <button type="submit" class="px-2.5 py-1 rounded-lg theme-text-secondary hover:theme-heading hover:bg-[#EAE6DD] border theme-border text-[11px] font-medium transition-colors cursor-pointer">
                            {{ __('Mark read') }}
                        </button>
                    </form>
                @endif
            </div>
        @empty
            <div class="py-12 text-center theme-text-muted text-xs">
                {{ __('No notifications matching current criteria.') }}
            </div>
        @endforelse
    </x-card>

    @if($notifications->hasPages())
        <div>{{ $notifications->links() }}</div>
    @endif
</div>
@endsection
