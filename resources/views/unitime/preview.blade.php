@extends('layouts.app')
@section('title', 'Preview Staged Timetable')
@section('content')

<div class="mb-8 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
    <div>
        <a href="/unitime-integration/dashboard#version-tab" class="text-xs font-bold text-slate-500 hover:text-slate-900 transition flex items-center gap-1.5 mb-2">
            <i class="fa-solid fa-arrow-left-long"></i> Back to Control Center
        </a>
        <h2 class="text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2">
            Preview Version: {{ $version->version_name }}
        </h2>
        <p class="text-sm text-slate-500 mt-1">Staged on {{ $version->created_at->format('d M Y, h:i A') }} • Source: {{ $version->source === 'unitime' ? 'UniTime API' : 'Manual Upload' }}</p>
    </div>
    <div class="flex items-center gap-2">
        @if($version->status !== 'published')
            <form action="{{ route('unitime.versions.publish', $version->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to publish this schedule? It will immediately replace the active timetable.');">
                @csrf
                <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold px-5 py-2.5 rounded-xl text-sm transition flex items-center gap-2 cursor-pointer shadow-sm">
                    <i class="fa-solid fa-circle-check"></i> Publish Draft Timetable
                </button>
            </form>
            <form action="{{ route('unitime.versions.delete', $version->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this draft?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="bg-red-50 hover:bg-red-100 text-red-650 font-bold px-4 py-2.5 rounded-xl text-sm transition flex items-center gap-2 cursor-pointer">
                    <i class="fa-solid fa-trash-can"></i> Delete Draft
                </button>
            </form>
        @else
            <span class="bg-emerald-100 text-emerald-800 text-xs font-black tracking-wide border border-emerald-200 px-4 py-2 rounded-full flex items-center gap-1.5">
                <i class="fa-solid fa-circle-check"></i> CURRENTLY PUBLISHED & ACTIVE
            </span>
        @endif
    </div>
</div>

<div class="bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-xs">
    <div class="px-6 py-4 border-b border-slate-100 flex justify-between items-center bg-slate-50">
        <h3 class="text-sm font-black uppercase tracking-wider text-slate-500">Staged Meetings Grid</h3>
        <span class="bg-indigo-50 border border-indigo-100 text-indigo-700 text-xs font-bold px-3 py-1 rounded-full">{{ $version->entries->count() }} Class Allocations</span>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-100 text-slate-400 font-bold text-xs uppercase">
                    <th class="px-6 py-4">Class Code</th>
                    <th class="px-6 py-4">Subject</th>
                    <th class="px-6 py-4">Teacher Staff ID</th>
                    <th class="px-6 py-4">Room Number</th>
                    <th class="px-6 py-4">Day</th>
                    <th class="px-6 py-4 text-center">Period</th>
                    <th class="px-6 py-4 text-right">Scheduled Hour</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-150">
                @forelse($version->entries->sortBy('day')->sortBy('period') as $entry)
                    <tr class="hover:bg-slate-50/50">
                        <td class="px-6 py-4 font-bold text-slate-900">{{ $entry->class_code }}</td>
                        <td class="px-6 py-4 text-slate-700 font-semibold">{{ $entry->subject }}</td>
                        <td class="px-6 py-4 text-slate-600 font-mono text-xs">{{ $entry->teacher_staff_id }}</td>
                        <td class="px-6 py-4 text-slate-600 font-medium">{{ $entry->room_number }}</td>
                        <td class="px-6 py-4 font-bold text-slate-950">{{ $entry->day }}</td>
                        <td class="px-6 py-4 text-center">
                            <span class="bg-indigo-50 text-indigo-800 text-xs font-black px-2.5 py-1 rounded-md border border-indigo-100">
                                Period {{ $entry->period }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-right text-slate-500 font-semibold text-xs">
                            {{ $entry->start_time }} - {{ $entry->end_time }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-12 text-slate-400">
                            <i class="fa-solid fa-circle-question text-3xl text-slate-200 mb-3 block"></i>
                            This timetable version has no class assignments mapped.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection
