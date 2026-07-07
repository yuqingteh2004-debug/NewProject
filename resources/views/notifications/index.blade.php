@extends('layouts.app')
@section('title', 'Notifications')
@section('content')

<div class="mb-6">
    <h2 class="text-xl font-bold text-slate-900">Notifications</h2>
    <p class="text-sm text-slate-500">Live updates from leave approvals, uncovered periods, and relief assignments.</p>
</div>

<section class="bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-xs max-w-3xl">
    <div class="px-5 py-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
        <h3 class="text-sm font-bold uppercase tracking-wider text-slate-500">Live System Updates</h3>
        <span class="text-xs bg-indigo-100 text-indigo-800 px-2.5 py-1 rounded-md font-bold">{{ $unreadCount ?? 0 }} unread</span>
    </div>

    <div class="divide-y divide-slate-100">
        @forelse($notifications as $notification)
            <article class="flex gap-4 p-5 {{ $notification->read_at ? '' : 'bg-indigo-50/40' }}">
                <div class="mt-1.5 shrink-0">
                    <div class="w-2.5 h-2.5 rounded-full
                        @if($notification->severity === 'danger') bg-rose-500
                        @elseif($notification->severity === 'warning') bg-amber-500
                        @elseif($notification->severity === 'success') bg-emerald-500
                        @else bg-indigo-500 @endif
                        {{ $notification->read_at ? 'opacity-30' : '' }}"></div>
                </div>
                <div class="flex-1">
                    <h4 class="text-sm font-semibold text-slate-900 {{ $notification->read_at ? 'opacity-70' : '' }}">{{ $notification->title }}</h4>
                    <p class="text-xs text-slate-500 mt-1">{{ $notification->message }}</p>
                    <p class="text-xs text-slate-400 mt-1">{{ $notification->created_at->diffForHumans() }}</p>
                </div>
                <div class="shrink-0 flex flex-col items-end gap-2">
                    @if(!$notification->read_at)
                        <span class="text-xs bg-indigo-100 text-indigo-800 px-2.5 py-1 rounded-md font-bold">New</span>
                    @endif
                    @if($notification->action_url)
                        <a href="{{ $notification->action_url }}" class="text-xs text-indigo-700 font-semibold hover:underline">Open</a>
                    @endif
                </div>
            </article>
        @empty
            <div class="text-center py-12 text-slate-400 font-medium">
                No live notifications yet. New leave and relief activity will appear here.
            </div>
        @endforelse
    </div>

    @if($notifications->hasPages())
        <div class="p-5 border-t border-slate-100">{{ $notifications->links() }}</div>
    @endif
</section>
@endsection
