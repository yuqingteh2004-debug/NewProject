@extends('layouts.app')
@section('title', 'Validate Timetable')
@section('content')

<div class="mb-6">
    <h2 class="text-xl font-bold text-slate-900">Validate Timetable</h2>
    <p class="text-sm text-slate-500">{{ $status }}</p>
</div>

<div class="grid grid-cols-1 sm:grid-cols-4 gap-4 mb-6">
    @foreach([
        ['label' => 'Timetable Rows', 'value' => $validation['totalTimetables'] ?? 0],
        ['label' => 'Classes', 'value' => $validation['totalClasses'] ?? 0],
        ['label' => 'Teachers', 'value' => $validation['totalTeachers'] ?? 0],
        ['label' => 'Rooms', 'value' => $validation['totalRooms'] ?? 0],
    ] as $card)
        <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-xs">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ $card['label'] }}</p>
            <p class="text-3xl font-bold text-slate-900 mt-2">{{ $card['value'] }}</p>
        </div>
    @endforeach
</div>

<section class="bg-white border border-slate-200 rounded-2xl p-6 shadow-xs">
    <h3 class="text-sm font-bold uppercase tracking-wider text-slate-500 mb-4">Validation Findings</h3>
    @if(empty($validation['conflicts']) && empty($validation['unassignedClasses']))
        <p class="text-sm text-emerald-700 bg-emerald-50 border border-emerald-100 rounded-lg p-3">No timetable conflicts found.</p>
    @else
        <div class="space-y-2">
            @foreach($validation['conflicts'] as $conflict)
                <p class="text-sm text-rose-700 bg-rose-50 border border-rose-100 rounded-lg p-3">{{ $conflict }}</p>
            @endforeach
            @foreach($validation['unassignedClasses'] as $issue)
                <p class="text-sm text-amber-700 bg-amber-50 border border-amber-100 rounded-lg p-3">{{ $issue }}</p>
            @endforeach
        </div>
    @endif
</section>
@endsection
