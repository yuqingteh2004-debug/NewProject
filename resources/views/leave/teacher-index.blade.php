<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Rivervale Portal - My Leave</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<body class="bg-slate-50 min-h-screen text-slate-800">
    <nav class="bg-white border-b border-slate-200 px-6 py-4 flex justify-between items-center shadow-xs">
        <div class="flex items-center gap-3">
            <div class="bg-indigo-600 text-white p-2 rounded-lg font-bold text-xl tracking-tight">R</div>
            <div>
                <h1 class="text-lg font-bold text-slate-900">Faculty Terminal</h1>
                <p class="text-xs text-slate-500">Rivervale Academic Management</p>
            </div>
        </div>
        <div class="flex items-center gap-4">
            <nav class="hidden sm:flex items-center gap-1 mr-2">
                <a href="/timetable" class="text-xs font-semibold text-slate-600 hover:bg-slate-100 px-3 py-2 rounded-lg transition">Timetable</a>
                <a href="/leave" class="text-xs font-semibold text-indigo-700 bg-indigo-50 px-3 py-2 rounded-lg">Leave</a>
                <a href="/relief" class="text-xs font-semibold text-slate-600 hover:bg-slate-100 px-3 py-2 rounded-lg transition">My Relief</a>
            </nav>
            <span class="text-sm font-medium text-slate-600">Instructor: {{ Auth::user()->name }}</span>
            <form action="/logout" method="POST">
                @csrf
                <button type="submit" class="text-xs font-semibold text-red-600 bg-red-50 hover:bg-red-100 px-3 py-2 rounded-lg transition">Sign Out</button>
            </form>
        </div>
    </nav>

    @php
        $leaveCollection = $myLeaves instanceof \Illuminate\Pagination\AbstractPaginator ? $myLeaves->getCollection() : collect($myLeaves);
        $leaveSections = [
            'pending' => ['title' => 'Pending Approval', 'tone' => 'amber'],
            'approved' => ['title' => 'Approved Leave', 'tone' => 'emerald'],
            'rejected' => ['title' => 'Rejected Leave', 'tone' => 'rose'],
        ];
    @endphp

    <main class="max-w-7xl mx-auto p-6 md:p-8">
        @if(session('success'))
            <div class="mb-6 p-4 bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 rounded-r-lg text-sm font-medium">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="mb-6 p-4 bg-rose-50 border-l-4 border-rose-500 text-rose-800 rounded-r-lg text-sm font-medium">{{ session('error') }}</div>
        @endif

        <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="text-xl font-bold text-slate-900">My Leave Requests</h2>
                <p class="text-sm text-slate-500">Submit leave and track approval status from the same faculty workspace.</p>
            </div>
            <button onclick="document.getElementById('leaveFormModal').classList.remove('hidden')" class="bg-indigo-600 text-white px-5 py-2.5 rounded-xl text-sm font-semibold hover:bg-indigo-700 transition shadow-sm">
                Submit New Leave
            </button>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            @foreach($leaveSections as $status => $section)
                @php $items = $leaveCollection->where('status', $status); @endphp
                <section class="bg-white border border-slate-200 rounded-2xl p-5 shadow-xs">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-sm font-bold uppercase tracking-wider text-slate-400">{{ $section['title'] }}</h3>
                        <span class="text-xs font-semibold text-slate-500 bg-slate-100 px-2.5 py-1 rounded-md">{{ $items->count() }}</span>
                    </div>

                    <div class="space-y-3">
                        @forelse($items as $leave)
                            <article class="border border-slate-200 rounded-xl p-4 hover:bg-slate-50/70 transition">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <h4 class="font-semibold text-slate-900 text-sm">{{ $leaveTypes[$leave->leave_type]['name'] ?? $leave->leave_type }}</h4>
                                        <p class="text-xs text-slate-500 mt-1">
                                            {{ \Carbon\Carbon::parse($leave->start_date)->format('d M Y') }} to {{ \Carbon\Carbon::parse($leave->end_date)->format('d M Y') }}
                                        </p>
                                    </div>
                                    <span class="text-xs font-bold px-2.5 py-1 rounded-md capitalize
                                        @if($status === 'pending') bg-amber-100 text-amber-800
                                        @elseif($status === 'approved') bg-emerald-100 text-emerald-800
                                        @else bg-rose-100 text-rose-800 @endif">
                                        {{ $status }}
                                    </span>
                                </div>

                                @if($leave->reason)
                                    <p class="text-xs text-slate-600 mt-3">{{ $leave->reason }}</p>
                                @endif

                                @if($status === 'rejected' && $leave->approval_notes)
                                    <p class="text-xs text-rose-700 bg-rose-50 border border-rose-100 rounded-lg p-2 mt-3">{{ $leave->approval_notes }}</p>
                                @endif

                                <p class="text-xs text-slate-400 mt-3">
                                    @if($status === 'approved' && $leave->approved_at)
                                        Approved {{ $leave->approved_at->diffForHumans() }}
                                    @else
                                        Submitted {{ $leave->created_at->diffForHumans() }}
                                    @endif
                                </p>
                            </article>
                        @empty
                            <div class="text-center py-10 text-slate-400 text-sm font-medium">
                                No {{ strtolower($section['title']) }}.
                            </div>
                        @endforelse
                    </div>
                </section>
            @endforeach
        </div>
    </main>

    <div id="leaveFormModal" class="{{ $errors->any() ? '' : 'hidden' }} fixed inset-0 bg-slate-950/50 flex items-center justify-center z-50 p-4">
        <div class="bg-white border border-slate-200 rounded-2xl shadow-xl max-w-lg w-full p-6">
            <div class="flex items-center justify-between mb-5">
                <div>
                    <h3 class="text-lg font-bold text-slate-900">Submit Leave Request</h3>
                    <p class="text-xs text-slate-500 mt-1">Maternity leave supports up to 98 days.</p>
                </div>
                <button onclick="document.getElementById('leaveFormModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-700 text-xl leading-none" type="button">&times;</button>
            </div>

            <form method="POST" action="{{ route('leave.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">Leave Type</label>
                    <select name="leave_type" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-200 focus:border-indigo-400" required>
                        <option value="">Select leave type...</option>
                        @foreach($leaveTypes as $key => $type)
                            <option value="{{ $key }}" @selected(old('leave_type') === $key)>{{ $type['name'] }}</option>
                        @endforeach
                    </select>
                    @error('leave_type') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">Start Date</label>
                        <input type="date" name="start_date" value="{{ old('start_date') }}" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-200 focus:border-indigo-400" required>
                        @error('start_date') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">End Date</label>
                        <input type="date" name="end_date" value="{{ old('end_date') }}" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-200 focus:border-indigo-400" required>
                        @error('end_date') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">Reason</label>
                    <textarea name="reason" rows="2" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-200 focus:border-indigo-400" placeholder="Brief reason...">{{ old('reason') }}</textarea>
                    @error('reason') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">Relief Instructions</label>
                    <textarea name="relief_instructions" rows="3" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-200 focus:border-indigo-400" placeholder="Lesson objectives, materials, and class expectations...">{{ old('relief_instructions') }}</textarea>
                    @error('relief_instructions') <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div class="flex gap-3 pt-2">
                    <button type="submit" class="flex-1 bg-indigo-600 text-white text-sm px-4 py-2.5 rounded-xl font-semibold hover:bg-indigo-700 transition">Submit Request</button>
                    <button type="button" onclick="document.getElementById('leaveFormModal').classList.add('hidden')" class="flex-1 bg-slate-100 text-slate-700 text-sm px-4 py-2.5 rounded-xl font-semibold hover:bg-slate-200 transition">Cancel</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
