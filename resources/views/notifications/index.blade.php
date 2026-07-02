@extends('layouts.app')
@section('title', 'Notifications')
@section('content')

<div class="bg-white rounded-xl border border-gray-200 p-5 max-w-2xl">
    <div class="flex items-center justify-between mb-5">
        <h2 class="text-sm font-semibold text-gray-800">All notifications</h2>
        <span class="text-xs bg-red-100 text-red-700 px-2.5 py-1 rounded-full font-medium">5 new</span>
    </div>

    @foreach([
        ['color'=>'bg-red-500','title'=>'Pn. Siti Rahimah submitted medical leave','desc'=>'Relief auto-generated for 3 periods today.','time'=>'Today, 6:45am','new'=>true],
        ['color'=>'bg-red-500','title'=>'Relief assignment pending approval','desc'=>'Period 3 — 4A Mathematics needs your approval.','time'=>'Today, 7:31am','new'=>true],
        ['color'=>'bg-amber-500','title'=>'Workload cap warning — En. Hafiz','desc'=>'En. Hafiz has 2 relief periods this week. Cap is 3 — 1 remaining.','time'=>'Today, 7:31am','new'=>true],
        ['color'=>'bg-red-500','title'=>'Period 5 relief pending','desc'=>'2B English — Mr. David Lim absent. Suggested: Pn. Aida.','time'=>'Today, 8:00am','new'=>true],
        ['color'=>'bg-red-500','title'=>'Period 6 relief pending','desc'=>'6C Science — En. Rajan on duty. Suggested: Pn. Kavitha.','time'=>'Today, 8:00am','new'=>true],
        ['color'=>'bg-green-500','title'=>'Timetable Week 26 published','desc'=>'Push notification sent to all 48 teachers successfully.','time'=>'Yesterday, 4:00pm','new'=>false],
        ['color'=>'bg-blue-500','title'=>'Leave request pending — Pn. Norzila','desc'=>'Professional Development, 24–25 Jun 2026. Awaiting KP approval.','time'=>'Yesterday, 2:15pm','new'=>false],
        ['color'=>'bg-green-500','title'=>'Timetable generation completed','desc'=>'Week 26 timetable generated successfully. 0 conflicts detected.','time'=>'Mon, 9:00am','new'=>false],
    ] as $n)
    <div class="flex gap-4 py-4 border-b border-gray-100 last:border-0 {{ $n['new'] ? 'bg-blue-50 -mx-5 px-5' : '' }}">
        <div class="mt-1.5 shrink-0">
            <div class="w-2.5 h-2.5 rounded-full {{ $n['color'] }} {{ !$n['new'] ? 'opacity-30' : '' }}"></div>
        </div>
        <div class="flex-1">
            <div class="text-sm font-medium text-gray-800 {{ $n['new'] ? '' : 'opacity-60' }}">{{ $n['title'] }}</div>
            <div class="text-xs text-gray-500 mt-0.5">{{ $n['desc'] }}</div>
            <div class="text-xs text-gray-400 mt-1">{{ $n['time'] }}</div>
        </div>
        @if($n['new'])
        <div class="shrink-0">
            <span class="text-xs bg-blue-100 text-blue-700 px-2 py-0.5 rounded-full">New</span>
        </div>
        @endif
    </div>
    @endforeach
</div>
@endsection
