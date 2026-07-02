@extends('layouts.app')
@section('title', 'Leave Management')
@section('content')

<div class="mb-6 flex items-center justify-between">
    <h2 class="text-lg font-semibold text-gray-800">Leave Management</h2>
    <button onclick="document.getElementById('leaveFormModal').classList.remove('hidden')" class="text-xs bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-md">
        <i class="fas fa-plus"></i> New Leave Request
    </button>
</div>

@if(session('success'))
    <div class="mb-4 bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg text-sm flex items-center gap-2">
        <i class="fas fa-check-circle"></i> {{ session('success') }}
    </div>
@endif

{{-- Leave Form Modal --}}
<div id="leaveFormModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
    <div class="bg-white rounded-xl shadow-lg max-w-md w-full mx-4 p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold text-gray-800">Submit Leave Request</h3>
            <button onclick="document.getElementById('leaveFormModal').classList.add('hidden')" class="text-gray-500 hover:text-gray-700">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <form method="POST" action="/leave/store" class="space-y-4">
            @csrf
            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">Teacher name</label>
                    <select name="teacher" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300">
                        <option>Select teacher...</option>
                        @foreach(['Pn. Siti Rahimah','Mr. David Lim','En. Rajan','Pn. Norzila','En. Hafiz','Pn. Aida','Pn. Kavitha','En. Farid'] as $t)
                        <option>{{ $t }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">Leave type</label>
                    <select name="leave_type" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300">
                        <option>Medical Leave</option>
                        <option>Personal Leave</option>
                        <option>Professional Development</option>
                        <option>Official Duty</option>
                        <option>Emergency Leave</option>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Start date</label>
                        <input type="date" name="start_date" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300" value="{{ date('Y-m-d') }}">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">End date</label>
                        <input type="date" name="end_date" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300" value="{{ date('Y-m-d') }}">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">Reason</label>
                    <textarea name="reason" rows="2" placeholder="Brief reason..." class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300"></textarea>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">Relief instructions for substitute teacher</label>
                    <textarea name="instructions" rows="3" placeholder="Lesson objectives, page numbers, materials, class expectations..." class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300"></textarea>
                </div>
                <button type="submit" class="bg-blue-500 hover:bg-blue-600 text-white text-sm px-4 py-2 rounded-lg flex items-center gap-2">
                    <i class="fas fa-paper-plane"></i> Submit request
                </button>
            </div>
        </form>
    </div>

    <div class="space-y-5">
        {{-- PENDING APPROVAL --}}
        <div class="bg-white rounded-xl border border-gray-200 p-5">
            <h2 class="text-sm font-semibold text-gray-800 mb-4">Pending KP approval</h2>
            @foreach([
                ['name'=>'Pn. Siti Rahimah','type'=>'Medical Leave','date'=>'24 Jun 2026','time'=>'6:45am'],
                ['name'=>'Pn. Norzila','type'=>'Professional Dev','date'=>'24–25 Jun 2026','time'=>'Yesterday'],
            ] as $l)
            <div class="border-l-4 border-amber-400 bg-amber-50 rounded-r-lg p-3 mb-3">
                <div class="flex items-start justify-between">
                    <div>
                        <div class="text-sm font-semibold text-gray-800">{{ $l['name'] }}</div>
                        <div class="text-xs text-gray-500 mt-0.5">{{ $l['type'] }} | {{ $l['date'] }}</div>
                        <div class="text-xs text-gray-400 mt-0.5">Submitted {{ $l['time'] }}</div>
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <a href="/leave/approve" class="text-xs bg-green-500 hover:bg-green-600 text-white px-3 py-1 rounded-md text-center">Approve</a>
                        <a href="/leave/reject" class="text-xs bg-red-500 hover:bg-red-600 text-white px-3 py-1 rounded-md text-center">Reject</a>
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        {{-- RECENT HISTORY --}}
        <div class="bg-white rounded-xl border border-gray-200 p-5">
            <h2 class="text-sm font-semibold text-gray-800 mb-4">Recent leave history</h2>
            @foreach([
                ['name'=>'En. Farid','type'=>'Official Duty','date'=>'20 Jun 2026','status'=>'approved'],
                ['name'=>'Pn. Rashidah','type'=>'Medical Leave','date'=>'18 Jun 2026','status'=>'approved'],
                ['name'=>'En. Shahril','type'=>'Personal Leave','date'=>'15 Jun 2026','status'=>'rejected'],
                ['name'=>'Pn. Lee','type'=>'Professional Dev','date'=>'10 Jun 2026','status'=>'approved'],
            ] as $l)
            <div class="flex items-center justify-between py-2.5 border-b border-gray-100 last:border-0">
                <div>
                    <div class="text-sm text-gray-800 font-medium">{{ $l['name'] }}</div>
                    <div class="text-xs text-gray-400">{{ $l['type'] }} — {{ $l['date'] }}</div>
                </div>
                @if($l['status']==='approved')
                    <span class="text-xs bg-green-100 text-green-700 px-2 py-0.5 rounded-full">Approved</span>
                @else
                    <span class="text-xs bg-red-100 text-red-700 px-2 py-0.5 rounded-full">Rejected</span>
                @endif
            </div>
            @endforeach
        </div>
    </div>

</div>
@endsection
