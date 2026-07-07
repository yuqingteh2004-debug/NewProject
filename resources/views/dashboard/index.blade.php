@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')

<div class="mb-6">
    <h2 class="text-xl font-bold text-slate-900">Admin Dashboard</h2>
    <p class="text-sm text-slate-500">Monitor daily timetable, leave, and relief operations.</p>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    @foreach([
        ['label' => 'Total Teachers', 'value' => '48', 'note' => '4 absent today', 'tone' => 'rose'],
        ['label' => 'Classes', 'value' => '24', 'note' => '6 year levels', 'tone' => 'slate'],
        ['label' => 'Relief Today', 'value' => '7', 'note' => '3 pending approval', 'tone' => 'amber'],
        ['label' => 'Leave Requests', 'value' => '2', 'note' => 'Pending KP approval', 'tone' => 'indigo'],
    ] as $card)
        <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-xs">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ $card['label'] }}</p>
            <p class="text-3xl font-bold text-slate-900 mt-2">{{ $card['value'] }}</p>
            <p class="text-xs mt-1
                @if($card['tone'] === 'rose') text-rose-500
                @elseif($card['tone'] === 'amber') text-amber-500
                @elseif($card['tone'] === 'indigo') text-indigo-500
                @else text-slate-400 @endif">
                {{ $card['note'] }}
            </p>
        </div>
    @endforeach
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
    <section class="bg-white border border-slate-200 rounded-2xl p-5 shadow-xs">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-sm font-bold uppercase tracking-wider text-slate-400">Today&apos;s Relief Alerts</h3>
            <span class="text-xs bg-amber-100 text-amber-800 px-2.5 py-1 rounded-md font-bold">3 pending</span>
        </div>

        @foreach([
            ['period' => 3, 'class' => '4A', 'subject' => 'Mathematics', 'absent' => 'Pn. Siti Rahimah', 'relief' => 'En. Hafiz'],
            ['period' => 5, 'class' => '2B', 'subject' => 'English', 'absent' => 'Mr. David Lim', 'relief' => 'Pn. Aida'],
            ['period' => 6, 'class' => '6C', 'subject' => 'Science', 'absent' => 'En. Rajan', 'relief' => 'Pn. Kavitha'],
        ] as $relief)
            <div class="border border-slate-200 rounded-xl p-4 mb-3 hover:bg-slate-50/70 transition">
                <div class="text-sm font-semibold text-slate-900">Period {{ $relief['period'] }} - {{ $relief['class'] }} {{ $relief['subject'] }}</div>
                <div class="text-xs text-slate-500 mt-1">Absent: {{ $relief['absent'] }} | Suggested: {{ $relief['relief'] }}</div>
                <a href="/relief" class="inline-flex mt-3 text-xs bg-indigo-600 text-white px-3 py-2 rounded-lg font-semibold hover:bg-indigo-700 transition">Manage Relief</a>
            </div>
        @endforeach
    </section>

    <section class="bg-white border border-slate-200 rounded-2xl p-5 shadow-xs">
        <h3 class="text-sm font-bold uppercase tracking-wider text-slate-400 mb-4">Absent Teachers Today</h3>
        @foreach([
            ['name' => 'Pn. Siti Rahimah', 'subject' => 'Mathematics', 'type' => 'Medical Leave', 'status' => 'absent'],
            ['name' => 'Mr. David Lim', 'subject' => 'English', 'type' => 'Emergency Leave', 'status' => 'absent'],
            ['name' => 'En. Rajan', 'subject' => 'Science', 'type' => 'Education Leave', 'status' => 'duty'],
            ['name' => 'Pn. Norzila', 'subject' => 'Malay', 'type' => 'Annual Leave', 'status' => 'training'],
        ] as $teacher)
            <div class="flex items-center justify-between py-3 border-b border-slate-100 last:border-0">
                <div>
                    <div class="text-sm font-semibold text-slate-900">{{ $teacher['name'] }}</div>
                    <div class="text-xs text-slate-500">{{ $teacher['subject'] }} - {{ $teacher['type'] }}</div>
                </div>
                <span class="text-xs px-2.5 py-1 rounded-md font-bold capitalize
                    @if($teacher['status'] === 'absent') bg-rose-100 text-rose-800
                    @elseif($teacher['status'] === 'duty') bg-amber-100 text-amber-800
                    @else bg-indigo-100 text-indigo-800 @endif">
                    {{ $teacher['status'] }}
                </span>
            </div>
        @endforeach
    </section>
</div>
@endsection
