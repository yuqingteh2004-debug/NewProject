<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Rivervale Portal - Administrator</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<body class="bg-slate-50 min-h-screen text-slate-800">
    <nav class="bg-white border-b border-slate-200 px-6 py-4 flex justify-between items-center shadow-xs">
        <div class="flex items-center gap-3">
            <div class="bg-emerald-600 text-white p-2 rounded-lg font-bold text-xl tracking-tight">R</div>
            <div>
                <h1 class="text-lg font-bold text-slate-900">Rivervale Admin Console</h1>
                <p class="text-xs text-slate-500">Connected Engine: UniTime Enterprise</p>
            </div>
        </div>
        <div class="flex items-center gap-4">
            <span class="text-sm font-medium text-slate-600">Welcome, Admin</span>
            <form action="/logout" method="POST">
                @csrf
                <button type="submit" class="text-xs font-semibold text-red-600 bg-red-50 hover:bg-red-100 px-3 py-2 rounded-lg transition">Sign Out</button>
            </form>
        </div>
    </nav>

    <main class="max-w-7xl mx-auto p-6 md:p-8">
        @if(session('success')) <div class="mb-6 p-4 bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 rounded-r-lg text-sm font-medium">{{ session('success') }}</div> @endif
        @if(session('error')) <div class="mb-6 p-4 bg-rose-50 border-l-4 border-rose-500 text-rose-800 rounded-r-lg text-sm font-medium">{{ session('error') }}</div> @endif

        <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm mb-8 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
            <div>
                <h2 class="text-base font-bold text-slate-900">Schedule Optimization Pipeline</h2>
                <p class="text-sm text-slate-500">Synchronize the local system matrix definitions or trigger incoming target constraint resolution sets.</p>
            </div>
            <div class="flex gap-3 w-full md:w-auto">
                <a href="{{ route('unitime.dashboard') }}" class="flex-1 md:flex-none text-center bg-indigo-600 text-white px-5 py-2.5 rounded-xl text-sm font-semibold hover:bg-indigo-700 transition shadow-sm">UniTime Workflow</a>
                <a href="{{ route('unitime.dashboard') }}#version-tab" class="flex-1 md:flex-none text-center bg-slate-100 text-slate-700 px-5 py-2.5 rounded-xl text-sm font-semibold hover:bg-slate-200 transition shadow-sm">Import Timetable</a>
            </div>
        </div>

        <h3 class="text-sm font-bold uppercase tracking-wider text-slate-400 mb-4">Master Distribution List</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @forelse($classes as $class)
                <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-xs flex flex-col justify-between">
                    <div>
                        <div class="flex justify-between items-start mb-3">
                            <span class="bg-slate-100 text-slate-700 font-semibold text-xs px-2.5 py-1 rounded-md">{{ $class->class_name }}</span>
                            @if($class->assigned_day)
                                <span class="bg-emerald-100 text-emerald-800 text-xs font-bold px-2.5 py-0.5 rounded-full">SOLVED</span>
                            @else
                                <span class="bg-amber-100 text-amber-800 text-xs font-bold px-2.5 py-0.5 rounded-full">AWAITING SOLVER</span>
                            @endif
                        </div>
                        <h4 class="font-bold text-slate-900 text-base mb-1">{{ $class->subject ?? 'Academic Class Block' }}</h4>
                        <p class="text-xs text-slate-500">Allocation Requirements: {{ $class->number_of_slots }} Periods</p>
                    </div>

                    <div class="border-t border-slate-100 pt-4 mt-4 text-xs text-slate-600 space-y-1.5">
                        <div class="flex justify-between"><span>Assigned Staff:</span> <span class="font-semibold text-slate-800">{{ $class->teacher->name ?? 'Unassigned' }}</span></div>
                        <div class="flex justify-between"><span>Target Venue:</span> <span class="font-semibold text-slate-800">{{ $class->room->room_number ?? 'Unassigned' }}</span></div>
                        @if($class->assigned_day)
                            <div class="flex justify-between bg-emerald-50/50 p-2 rounded-lg mt-2 text-emerald-900 font-semibold">
                                <span>Scheduled Allocation:</span>
                                <span>{{ $class->assigned_day }} @ {{ $class->assigned_time }}</span>
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <div class="col-span-full text-center py-12 bg-white border border-dashed rounded-2xl text-slate-400">No core class mapping definitions located in database schema.</div>
            @endforelse
        </div>
    </main>
</body>
</html>
