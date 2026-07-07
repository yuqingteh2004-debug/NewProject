@extends('layouts.app')
@section('title', 'UniTime Upload')
@section('content')

<div class="mb-6">
    <h2 class="text-xl font-bold text-slate-900">UniTime Upload Result</h2>
    <p class="text-sm text-slate-500">School data upload status from Laravel to UniTime.</p>
</div>

<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
    @foreach([
        ['label' => 'Teachers', 'ok' => $results['teachers'] ?? false, 'count' => $teacherCount ?? 0],
        ['label' => 'Rooms', 'ok' => $results['rooms'] ?? false, 'count' => $roomCount ?? 0],
        ['label' => 'Classes', 'ok' => $results['classes'] ?? false, 'count' => $classCount ?? 0],
    ] as $item)
        <div class="bg-white border {{ $item['ok'] ? 'border-emerald-200' : 'border-rose-200' }} rounded-2xl p-5 shadow-xs">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ $item['label'] }}</p>
            <p class="text-2xl font-bold mt-2 {{ $item['ok'] ? 'text-emerald-600' : 'text-rose-600' }}">{{ $item['ok'] ? 'Uploaded' : 'Failed' }}</p>
            <p class="text-xs text-slate-500 mt-1">{{ $item['count'] }} records</p>
        </div>
    @endforeach
</div>

<a href="{{ route('unitime.dashboard') }}" class="inline-flex bg-slate-100 text-slate-700 px-4 py-2 rounded-lg text-sm font-semibold hover:bg-slate-200 transition">Back to workflow</a>
@endsection
