@extends('layouts.app')
@section('title', 'Import UniTime Timetable')
@section('content')

<div class="mb-6">
    <h2 class="text-xl font-bold text-slate-900">Import Solved Timetable</h2>
    <p class="text-sm text-slate-500">Upload the XML timetable exported from UniTime. Laravel will store rows in the timetable table for relief matching.</p>
</div>

<section class="bg-white border border-slate-200 rounded-2xl p-6 shadow-xs max-w-xl">
    <form method="POST" action="{{ route('unitime.step3') }}" enctype="multipart/form-data" class="space-y-4">
        @csrf
        <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">Timetable XML</label>
            <input type="file" name="timetable_xml" accept=".xml,text/xml" required class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">
        </div>
        <button type="submit" class="bg-indigo-600 text-white px-5 py-2.5 rounded-xl text-sm font-semibold hover:bg-indigo-700 transition">Import Timetable</button>
    </form>
</section>
@endsection
