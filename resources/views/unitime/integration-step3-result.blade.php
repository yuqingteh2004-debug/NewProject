@extends('layouts.app')
@section('title', 'Timetable Import Result')
@section('content')

<div class="mb-6">
    <h2 class="text-xl font-bold text-slate-900">Timetable Import Result</h2>
    <p class="text-sm text-slate-500">{{ $importedCount ?? 0 }} timetable entries imported. Total rows: {{ $totalTimetables ?? 0 }}.</p>
</div>

<section class="bg-white border border-slate-200 rounded-2xl p-6 shadow-xs">
    @if(!empty($errors))
        <h3 class="text-sm font-bold uppercase tracking-wider text-amber-600 mb-3">Import Warnings</h3>
        <div class="space-y-2">
            @foreach($errors as $error)
                <p class="text-sm text-slate-600 bg-amber-50 border border-amber-100 rounded-lg p-3">{{ $error }}</p>
            @endforeach
        </div>
    @else
        <p class="text-sm text-emerald-700 bg-emerald-50 border border-emerald-100 rounded-lg p-3">Import completed without warnings.</p>
    @endif
</section>
@endsection
