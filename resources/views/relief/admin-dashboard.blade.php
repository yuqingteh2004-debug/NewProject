@extends('layouts.app')
@section('title', 'E-Relief Management')
@section('content')

<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
        <h2 class="text-xl font-bold text-slate-900">E-Relief Management</h2>
        <p class="text-sm text-slate-500">Monitor and generate relief assignments for staff absences.</p>
    </div>
    <form method="POST" action="{{ route('relief.generate-daily') }}">
        @csrf
        <button type="submit" class="bg-indigo-600 text-white px-5 py-2.5 rounded-xl text-sm font-semibold hover:bg-indigo-700 transition shadow-sm">Auto-generate Today</button>
    </form>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    @foreach([
        ['label' => 'Relief Today', 'value' => $stats['today_total'] ?? 0, 'tone' => 'slate'],
        ['label' => 'Assigned', 'value' => $stats['today_assigned'] ?? 0, 'tone' => 'emerald'],
        ['label' => 'Pending', 'value' => $stats['pending'] ?? 0, 'tone' => 'amber'],
        ['label' => 'This Week', 'value' => $stats['this_week'] ?? 0, 'tone' => 'indigo'],
    ] as $card)
        <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-xs">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ $card['label'] }}</p>
            <p class="text-3xl font-bold mt-2
                @if($card['tone'] === 'emerald') text-emerald-600
                @elseif($card['tone'] === 'amber') text-amber-500
                @elseif($card['tone'] === 'indigo') text-indigo-500
                @else text-slate-900 @endif">
                {{ $card['value'] }}
            </p>
        </div>
    @endforeach
</div>

<div class="grid grid-cols-1 xl:grid-cols-5 gap-5">
    <section class="xl:col-span-3 bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-xs">
        <div class="px-5 py-4 border-b border-slate-200 bg-slate-50">
            <h3 class="text-sm font-bold uppercase tracking-wider text-slate-500">Today&apos;s Assignments</h3>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse($todayReliefs as $relief)
                @php
                    $className = optional(optional($relief->timetable)->schoolClass)->class_name ?? 'Class';
                    $subject = optional($relief->timetable)->subject ?? 'Subject';
                @endphp
                <article class="p-5 hover:bg-slate-50/70 transition">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <h4 class="text-sm font-bold text-slate-900">{{ $className }} - {{ $subject }}</h4>
                            <p class="text-xs text-slate-500 mt-1">
                                Absent: {{ optional($relief->absentTeacher)->name ?? 'Unknown' }}
                                @if($relief->reliefTeacher)
                                    | Relief: <span class="font-semibold text-slate-700">{{ $relief->reliefTeacher->name }}</span>
                                @else
                                    | <span class="text-amber-600 font-semibold">Unassigned</span>
                                @endif
                            </p>
                        </div>
                        <span class="text-xs px-2.5 py-1 rounded-md font-bold shrink-0 capitalize
                            @if($relief->status === 'assigned' || $relief->status === 'completed') bg-emerald-100 text-emerald-800
                            @else bg-amber-100 text-amber-800 @endif">
                            {{ $relief->status === 'pending' ? 'Pending' : $relief->status }}
                        </span>
                    </div>
                </article>
            @empty
                <div class="text-center py-12 text-slate-400 font-medium">No relief assignments for today.</div>
            @endforelse
        </div>
    </section>

    <section class="xl:col-span-2 bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-xs">
        <div class="px-5 py-4 border-b border-slate-200 bg-slate-50">
            <h3 class="text-sm font-bold uppercase tracking-wider text-slate-500">Pending Assignments</h3>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse($pendingReliefs as $relief)
                @php $className = optional(optional($relief->timetable)->schoolClass)->class_name ?? 'Class'; @endphp
                <article class="p-5">
                    <h4 class="text-sm font-bold text-slate-900">{{ optional($relief->absentTeacher)->name ?? 'Unknown' }}</h4>
                    <p class="text-xs text-slate-500 mt-1">{{ \Carbon\Carbon::parse($relief->date)->format('d M Y') }} - {{ $className }}</p>
                    <p class="text-xs text-amber-600 font-semibold mt-2">Awaiting admin assignment</p>
                </article>
            @empty
                <div class="text-center py-12 text-slate-400 font-medium">No pending relief assignments.</div>
            @endforelse
        </div>

        @if($pendingReliefs->hasPages())
            <div class="p-5 border-t border-slate-100">{{ $pendingReliefs->links() }}</div>
        @endif
    </section>
</div>
@endsection
