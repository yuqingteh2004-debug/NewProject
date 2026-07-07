@extends('layouts.app')
@section('title', 'Leave Approval Management')
@section('content')

@php
    $leaveTypes = config('rivervale.leave_types');
@endphp

<div class="mb-6">
    <h2 class="text-xl font-bold text-slate-900">Leave Approval Management</h2>
    <p class="text-sm text-slate-500">Review and approve teacher leave requests.</p>
</div>

<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
    <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-xs">
        <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Pending Approval</p>
        <p class="text-3xl font-bold text-amber-500 mt-2">{{ $stats['pending'] ?? 0 }}</p>
    </div>
    <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-xs">
        <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Approved This Week</p>
        <p class="text-3xl font-bold text-emerald-600 mt-2">{{ $stats['approved_this_week'] ?? 0 }}</p>
    </div>
    <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-xs">
        <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Total Teachers</p>
        <p class="text-3xl font-bold text-slate-900 mt-2">{{ \App\Models\Teacher::count() }}</p>
    </div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-5 gap-5">
    <section class="xl:col-span-3 bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-xs">
        <div class="px-5 py-4 border-b border-slate-200 bg-slate-50">
            <h3 class="text-sm font-bold uppercase tracking-wider text-slate-500">Pending Leave Requests</h3>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse($pendingLeaves as $leave)
                <article class="p-5 hover:bg-slate-50/70 transition">
                    <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4">
                        <div>
                            <div class="flex items-center gap-2 mb-2">
                                <h4 class="text-sm font-bold text-slate-900">{{ $leave->teacher->name ?? 'Unknown Teacher' }}</h4>
                                <span class="text-xs bg-amber-100 text-amber-800 px-2.5 py-1 rounded-md font-bold">Pending</span>
                            </div>
                            <div class="text-xs text-slate-600 space-y-1">
                                <div><span class="font-semibold text-slate-700">Leave Type:</span> {{ $leaveTypes[$leave->leave_type]['name'] ?? $leave->leave_type }}</div>
                                <div><span class="font-semibold text-slate-700">Period:</span> {{ \Carbon\Carbon::parse($leave->start_date)->format('d M Y') }} to {{ \Carbon\Carbon::parse($leave->end_date)->format('d M Y') }}</div>
                                @if($leave->reason)
                                    <div><span class="font-semibold text-slate-700">Reason:</span> {{ $leave->reason }}</div>
                                @endif
                                @if($leave->relief_instructions)
                                    <div><span class="font-semibold text-slate-700">Relief Instructions:</span> {{ \Illuminate\Support\Str::limit($leave->relief_instructions, 90) }}</div>
                                @endif
                                <div class="text-slate-400 pt-1">Submitted {{ $leave->created_at->diffForHumans() }}</div>
                            </div>
                        </div>

                        <div class="flex md:flex-col gap-2 shrink-0">
                            <form method="POST" action="{{ route('leave.approve', $leave->id) }}">
                                @csrf
                                <button type="submit" class="w-24 text-xs bg-emerald-600 text-white px-3 py-2 rounded-lg font-semibold hover:bg-emerald-700 transition">Approve</button>
                            </form>
                            <button onclick="openRejectModal({{ $leave->id }})" class="w-24 text-xs bg-rose-600 text-white px-3 py-2 rounded-lg font-semibold hover:bg-rose-700 transition">Reject</button>
                        </div>
                    </div>
                </article>
            @empty
                <div class="text-center py-12 text-slate-400 font-medium">No pending leave requests.</div>
            @endforelse
        </div>

        @if($pendingLeaves->hasPages())
            <div class="p-5 border-t border-slate-100">{{ $pendingLeaves->links() }}</div>
        @endif
    </section>

    <section class="xl:col-span-2 bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-xs">
        <div class="px-5 py-4 border-b border-slate-200 bg-slate-50">
            <h3 class="text-sm font-bold uppercase tracking-wider text-slate-500">Approved Leave</h3>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse($approvedLeaves as $leave)
                <article class="p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h4 class="text-sm font-bold text-slate-900">{{ $leave->teacher->name ?? 'Unknown Teacher' }}</h4>
                            <p class="text-xs text-slate-600 mt-1">{{ $leaveTypes[$leave->leave_type]['name'] ?? $leave->leave_type }}</p>
                            <p class="text-xs text-slate-500 mt-1">{{ \Carbon\Carbon::parse($leave->start_date)->format('d M Y') }} to {{ \Carbon\Carbon::parse($leave->end_date)->format('d M Y') }}</p>
                            @if($leave->approved_at)
                                <p class="text-xs text-emerald-700 mt-2">Approved {{ $leave->approved_at->diffForHumans() }}</p>
                            @endif
                        </div>
                        <span class="text-xs bg-emerald-100 text-emerald-800 px-2.5 py-1 rounded-md font-bold">Approved</span>
                    </div>
                </article>
            @empty
                <div class="text-center py-12 text-slate-400 font-medium">No approved upcoming leave requests.</div>
            @endforelse
        </div>

        @if($approvedLeaves->hasPages())
            <div class="p-5 border-t border-slate-100">{{ $approvedLeaves->links() }}</div>
        @endif
    </section>
</div>

<div id="rejectModal" class="hidden fixed inset-0 bg-slate-950/50 flex items-center justify-center z-50 p-4">
    <div class="bg-white border border-slate-200 rounded-2xl shadow-xl max-w-md w-full p-6">
        <h3 class="text-lg font-bold text-slate-900 mb-4">Reject Leave Request</h3>

        <form id="rejectForm" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">Rejection Reason</label>
                <textarea name="approval_notes" rows="4" placeholder="Explain why this leave request is being rejected..." required class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-rose-200 focus:border-rose-400"></textarea>
            </div>

            <div class="flex gap-3 pt-2">
                <button type="submit" class="flex-1 bg-rose-600 text-white text-sm px-4 py-2.5 rounded-xl font-semibold hover:bg-rose-700 transition">Reject Request</button>
                <button type="button" onclick="closeRejectModal()" class="flex-1 bg-slate-100 text-slate-700 text-sm px-4 py-2.5 rounded-xl font-semibold hover:bg-slate-200 transition">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
function openRejectModal(leaveId) {
    const form = document.getElementById('rejectForm');
    form.action = `/leave/${leaveId}/reject`;
    document.getElementById('rejectModal').classList.remove('hidden');
}

function closeRejectModal() {
    document.getElementById('rejectModal').classList.add('hidden');
}
</script>

@endsection
