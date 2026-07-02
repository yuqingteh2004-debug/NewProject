@extends('layouts.app')
@section('title', 'E-Relief')
@section('content')

<div class="grid grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-xl border border-gray-200 p-4">
        <div class="text-xs text-gray-500 mb-1">Relief today</div>
        <div class="text-3xl font-bold text-gray-800">7</div>
    </div>
    <div class="bg-white rounded-xl border border-gray-200 p-4">
        <div class="text-xs text-gray-500 mb-1">Auto-assigned</div>
        <div class="text-3xl font-bold text-green-600">4</div>
    </div>
    <div class="bg-white rounded-xl border border-gray-200 p-4">
        <div class="text-xs text-gray-500 mb-1">Pending</div>
        <div class="text-3xl font-bold text-amber-500">3</div>
    </div>
    <div class="bg-white rounded-xl border border-gray-200 p-4">
        <div class="text-xs text-gray-500 mb-1">Pool available</div>
        <div class="text-3xl font-bold text-blue-500">12</div>
    </div>
</div>

<div class="grid grid-cols-5 gap-5">

    {{-- ASSIGNMENTS --}}
    <div class="col-span-3 bg-white rounded-xl border border-gray-200 p-5">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-sm font-semibold text-gray-800">Today's assignments</h2>
            <a href="/relief/generate" class="bg-blue-500 hover:bg-blue-600 text-white text-xs px-3 py-1.5 rounded-lg flex items-center gap-1.5">
                <i class="fas fa-magic"></i> Auto-generate
            </a>
        </div>

        @foreach([
            ['period'=>1,'class'=>'3A','subject'=>'Malay','absent'=>'Pn. Norzila','relief'=>'En. Farid','dept'=>'Malay dept','status'=>'approved'],
            ['period'=>2,'class'=>'5B','subject'=>'English','absent'=>'Mr. David Lim','relief'=>'Pn. Aida','dept'=>'English dept','status'=>'approved'],
            ['period'=>3,'class'=>'4A','subject'=>'Mathematics','absent'=>'Pn. Siti Rahimah','relief'=>'En. Hafiz','dept'=>'Maths dept','status'=>'pending'],
            ['period'=>5,'class'=>'2B','subject'=>'English','absent'=>'Mr. David Lim','relief'=>'Pn. Aida','dept'=>'English dept','status'=>'pending'],
            ['period'=>6,'class'=>'6C','subject'=>'Science','absent'=>'En. Rajan','relief'=>'Pn. Kavitha','dept'=>'Science dept','status'=>'pending'],
        ] as $r)
        <div class="flex items-start justify-between py-3 border-b border-gray-100 last:border-0">
            <div>
                <div class="text-sm font-semibold text-gray-800">P{{ $r['period'] }} — {{ $r['class'] }} {{ $r['subject'] }}</div>
                <div class="text-xs text-gray-500 mt-0.5">
                    Absent: {{ $r['absent'] }} → Relief: <span class="font-medium text-gray-700">{{ $r['relief'] }}</span>
                    <span class="text-gray-400">({{ $r['dept'] }})</span>
                </div>
            </div>
            @if($r['status']==='approved')
                <span class="text-xs bg-green-100 text-green-700 px-2.5 py-1 rounded-full font-medium shrink-0">Approved</span>
            @else
                <div class="flex gap-2 shrink-0">
                    <a href="/relief/approve/{{ $r['period'] }}" class="text-xs bg-green-500 hover:bg-green-600 text-white px-3 py-1 rounded-md">Approve</a>
                    <a href="/relief/reassign/{{ $r['period'] }}" class="text-xs border border-gray-300 text-gray-600 px-3 py-1 rounded-md hover:bg-gray-50">Reassign</a>
                </div>
            @endif
        </div>
        @endforeach
    </div>

    {{-- RELIEF POOL --}}
    <div class="col-span-2 bg-white rounded-xl border border-gray-200 p-5">
        <h2 class="text-sm font-semibold text-gray-800 mb-4">Available relief pool</h2>
        @foreach([
            ['name'=>'En. Hafiz','subject'=>'Maths','used'=>1,'cap'=>3],
            ['name'=>'Pn. Aida','subject'=>'English','used'=>2,'cap'=>3],
            ['name'=>'Pn. Kavitha','subject'=>'Science','used'=>0,'cap'=>3],
            ['name'=>'En. Farid','subject'=>'Malay','used'=>1,'cap'=>3],
            ['name'=>'Pn. Rashidah','subject'=>'English','used'=>0,'cap'=>3],
            ['name'=>'En. Shahril','subject'=>'PE','used'=>2,'cap'=>3],
        ] as $t)
        <div class="flex items-center justify-between py-2.5 border-b border-gray-100 last:border-0">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-full bg-blue-100 text-blue-700 text-xs font-semibold flex items-center justify-center">
                    {{ strtoupper(substr($t['name'],0,1)).strtoupper(substr(explode('.',$t['name'])[1]??'x',0,1)) }}
                </div>
                <div>
                    <div class="text-sm font-medium text-gray-800">{{ $t['name'] }}</div>
                    <div class="text-xs text-gray-400">{{ $t['subject'] }} | {{ $t['used'] }}/{{ $t['cap'] }} relief</div>
                </div>
            </div>
            @if($t['used'] >= $t['cap'])
                <span class="text-xs bg-red-100 text-red-700 px-2 py-0.5 rounded-full">Cap reached</span>
            @else
                <span class="text-xs bg-green-100 text-green-700 px-2 py-0.5 rounded-full">Available</span>
            @endif
        </div>
        @endforeach
    </div>

</div>
@endsection
