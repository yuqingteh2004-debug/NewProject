<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Rivervale Portal - My Relief</title>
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
                <a href="/leave" class="text-xs font-semibold text-slate-600 hover:bg-slate-100 px-3 py-2 rounded-lg transition">Leave</a>
                <a href="/relief" class="text-xs font-semibold text-indigo-700 bg-indigo-50 px-3 py-2 rounded-lg">My Relief</a>
            </nav>
            <span class="text-sm font-medium text-slate-600">Instructor: {{ Auth::user()->name }}</span>
            <form action="/logout" method="POST">
                @csrf
                <button type="submit" class="text-xs font-semibold text-red-600 bg-red-50 hover:bg-red-100 px-3 py-2 rounded-lg transition">Sign Out</button>
            </form>
        </div>
    </nav>

    <main class="max-w-7xl mx-auto p-6 md:p-8">
        @if(session('success'))
            <div class="mb-6 p-4 bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 rounded-r-lg text-sm font-medium">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="mb-6 p-4 bg-rose-50 border-l-4 border-rose-500 text-rose-800 rounded-r-lg text-sm font-medium">{{ session('error') }}</div>
        @endif

        <div class="mb-6">
            <h2 class="text-xl font-bold text-slate-900">My Relief Assignments</h2>
            <p class="text-sm text-slate-500">View relief duties assigned to you and mark completed assignments.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
            <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-xs">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Relief This Week</p>
                <p class="text-3xl font-bold text-slate-900 mt-2">{{ $stats['this_week'] ?? 0 }}</p>
            </div>
            <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-xs">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Completed Last 30 Days</p>
                <p class="text-3xl font-bold text-emerald-600 mt-2">{{ $stats['completed'] ?? 0 }}</p>
            </div>
        </div>

        <section class="bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-xs mb-6">
            <div class="px-5 py-4 border-b border-slate-200 bg-slate-50">
                <h3 class="text-sm font-bold uppercase tracking-wider text-slate-500">Upcoming Relief Duties</h3>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse($myReliefs as $relief)
                    @php
                        $timetable = $relief->timetable;
                        $schoolClass = optional($timetable)->schoolClass;
                    @endphp
                    <article class="p-5 hover:bg-slate-50/70 transition">
                        <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="bg-indigo-50 text-indigo-700 px-2.5 py-1 rounded-md text-xs font-semibold">
                                        {{ \Carbon\Carbon::parse($relief->date)->format('d M Y') }}
                                    </span>
                                    @if($timetable)
                                        <span class="text-xs text-slate-500">Period {{ $timetable->period }} | {{ $timetable->start_time }} - {{ $timetable->end_time }}</span>
                                    @endif
                                </div>
                                <h4 class="font-bold text-slate-900 text-base mt-3">
                                    {{ optional($schoolClass)->class_name ?? 'Class' }}
                                    @if(optional($timetable)->subject)
                                        <span class="text-slate-500 font-semibold">- {{ $timetable->subject }}</span>
                                    @endif
                                </h4>
                                <p class="text-sm text-slate-600 mt-1">Covering for {{ optional($relief->absentTeacher)->name ?? 'Unknown teacher' }}</p>
                                @if($relief->reason)
                                    <p class="text-xs text-slate-500 mt-2">{{ $relief->reason }}</p>
                                @endif
                            </div>

                            <div class="flex md:flex-col items-start md:items-end gap-2 shrink-0">
                                <span class="text-xs px-2.5 py-1 rounded-md font-bold capitalize
                                    @if($relief->status === 'assigned') bg-amber-100 text-amber-800
                                    @elseif($relief->status === 'completed') bg-emerald-100 text-emerald-800
                                    @else bg-slate-100 text-slate-700 @endif">
                                    {{ $relief->status }}
                                </span>
                                @if($relief->status === 'assigned')
                                    <form method="POST" action="{{ route('relief.complete', $relief->id) }}">
                                        @csrf
                                        <button type="submit" class="text-xs bg-emerald-600 text-white px-3 py-2 rounded-lg font-semibold hover:bg-emerald-700 transition">
                                            Mark Completed
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="text-center py-12 text-slate-400 font-medium">No upcoming relief assignments.</div>
                @endforelse
            </div>
        </section>

        @if($myAbsences->count() > 0)
            <section class="bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-xs">
                <div class="px-5 py-4 border-b border-slate-200 bg-slate-50">
                    <h3 class="text-sm font-bold uppercase tracking-wider text-slate-500">My Approved Leave</h3>
                </div>
                <div class="divide-y divide-slate-100">
                    @foreach($myAbsences as $leave)
                        <div class="p-4 text-sm text-slate-700 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                            <span class="font-semibold text-slate-900">{{ config('rivervale.leave_types.' . $leave->leave_type . '.name', ucfirst($leave->leave_type)) }}</span>
                            <span class="text-xs text-slate-500">
                                {{ \Carbon\Carbon::parse($leave->start_date)->format('d M') }} to {{ \Carbon\Carbon::parse($leave->end_date)->format('d M Y') }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    </main>
</body>
</html>
