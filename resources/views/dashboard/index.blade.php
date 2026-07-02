@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')

{{-- METRICS --}}
<div class="grid grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-xl border border-gray-200 p-4">
        <div class="text-xs text-gray-500 mb-1">Total teachers</div>
        <div class="text-3xl font-bold text-gray-800">48</div>
        <div class="text-xs text-red-500 mt-1"><i class="fas fa-circle text-red-400"></i> 4 absent today</div>
    </div>
    <div class="bg-white rounded-xl border border-gray-200 p-4">
        <div class="text-xs text-gray-500 mb-1">Classes</div>
        <div class="text-3xl font-bold text-gray-800">24</div>
        <div class="text-xs text-gray-400 mt-1">6 year levels</div>
    </div>
    <div class="bg-white rounded-xl border border-gray-200 p-4">
        <div class="text-xs text-gray-500 mb-1">Relief today</div>
        <div class="text-3xl font-bold text-gray-800">7</div>
        <div class="text-xs text-amber-500 mt-1"><i class="fas fa-clock"></i> 3 pending approval</div>
    </div>
    <div class="bg-white rounded-xl border border-gray-200 p-4">
        <div class="text-xs text-gray-500 mb-1">Leave requests</div>
        <div class="text-3xl font-bold text-gray-800">2</div>
        <div class="text-xs text-amber-500 mt-1">Pending KP approval</div>
    </div>
</div>

<div class="grid grid-cols-2 gap-5">

    {{-- RELIEF ALERTS --}}
    <div class="bg-white rounded-xl border border-gray-200 p-5">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-sm font-semibold text-gray-800">Today's relief alerts</h2>
            <span class="text-xs bg-amber-100 text-amber-700 px-2 py-0.5 rounded-full font-medium">3 pending</span>
        </div>

        @foreach([
            ['period'=>3,'class'=>'4A','subject'=>'Mathematics','absent'=>'Pn. Siti Rahimah','relief'=>'En. Hafiz'],
            ['period'=>5,'class'=>'2B','subject'=>'English','absent'=>'Mr. David Lim','relief'=>'Pn. Aida'],
            ['period'=>6,'class'=>'6C','subject'=>'Science','absent'=>'En. Rajan','relief'=>'Pn. Kavitha'],
        ] as $r)
        <div class="border-l-4 border-amber-400 bg-amber-50 rounded-r-lg p-3 mb-3">
            <div class="text-sm font-semibold text-gray-800">Period {{ $r['period'] }} — {{ $r['class'] }} {{ $r['subject'] }}</div>
            <div class="text-xs text-gray-500 mt-0.5">Absent: {{ $r['absent'] }} &nbsp;|&nbsp; Suggested: {{ $r['relief'] }}</div>
            <div class="flex gap-2 mt-2">
                <a href="/relief/approve/{{ $r['period'] }}" class="text-xs bg-green-500 hover:bg-green-600 text-white px-3 py-1 rounded-md">Approve</a>
                <a href="/relief" class="text-xs bg-white border border-gray-300 text-gray-600 px-3 py-1 rounded-md hover:bg-gray-50">Reassign</a>
            </div>
        </div>
        @endforeach
    </div>

    {{-- ABSENT TEACHERS --}}
    <div class="bg-white rounded-xl border border-gray-200 p-5">
        <h2 class="text-sm font-semibold text-gray-800 mb-4">Absent teachers today</h2>
        @foreach([
            ['name'=>'Pn. Siti Rahimah','subject'=>'Mathematics','type'=>'Medical Leave','status'=>'absent'],
            ['name'=>'Mr. David Lim','subject'=>'English','type'=>'Personal Leave','status'=>'absent'],
            ['name'=>'En. Rajan','subject'=>'Science','type'=>'Official Duty','status'=>'duty'],
            ['name'=>'Pn. Norzila','subject'=>'Malay','type'=>'Professional Dev','status'=>'training'],
        ] as $t)
        <div class="flex items-center justify-between py-2.5 border-b border-gray-100 last:border-0">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-full bg-red-100 text-red-700 text-xs font-semibold flex items-center justify-center">
                    {{ strtoupper(substr($t['name'],0,1)).strtoupper(substr(explode(' ',$t['name'])[1]??'x',0,1)) }}
                </div>
                <div>
                    <div class="text-sm font-medium text-gray-800">{{ $t['name'] }}</div>
                    <div class="text-xs text-gray-400">{{ $t['subject'] }} — {{ $t['type'] }}</div>
                </div>
            </div>
            @if($t['status']==='absent')
                <span class="text-xs bg-red-100 text-red-700 px-2 py-0.5 rounded-full">Absent</span>
            @elseif($t['status']==='duty')
                <span class="text-xs bg-amber-100 text-amber-700 px-2 py-0.5 rounded-full">On duty</span>
            @else
                <span class="text-xs bg-blue-100 text-blue-700 px-2 py-0.5 rounded-full">Training</span>
            @endif
        </div>
        @endforeach
    </div>

</div>
@endsection
