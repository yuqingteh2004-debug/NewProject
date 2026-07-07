<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Rivervale Portal - Student Registry</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<body class="bg-slate-50 min-h-screen text-slate-800">
    <nav class="bg-white border-b border-slate-200 px-6 py-4 flex justify-between items-center shadow-xs">
        <div class="flex items-center gap-3">
            <div class="bg-indigo-600 text-white p-2 rounded-lg font-bold text-xl tracking-tight">R</div>
            <div>
                <h1 class="text-lg font-bold text-slate-900">Student Access Station</h1>
                <p class="text-xs text-slate-500">Rivervale Academic Management</p>
            </div>
        </div>
        <div class="flex items-center gap-4">
            <nav class="hidden sm:flex items-center gap-1 mr-2">
                <a href="/timetable" class="text-xs font-semibold text-indigo-700 bg-indigo-50 px-3 py-2 rounded-lg">Timetable</a>
            </nav>
            <div class="text-right hidden sm:block">
                <span class="block text-sm font-medium text-slate-800">{{ Auth::user()->name }}</span>
                <span class="block text-xs font-semibold text-indigo-600 uppercase tracking-wider">{{ Auth::user()->cohort_name }}</span>
            </div>
            <form action="/logout" method="POST">
                @csrf
                <button type="submit" class="text-xs font-semibold text-red-600 bg-red-50 hover:bg-red-100 px-3 py-2 rounded-lg transition">Sign Out</button>
            </form>
        </div>
    </nav>

    <main class="max-w-7xl mx-auto p-6 md:p-8">
        <div class="mb-6">
            <h2 class="text-xl font-bold text-slate-900">My Class Timetable</h2>
            <p class="text-sm text-slate-500">Schedule for class <strong class="font-bold text-slate-700">{{ Auth::user()->cohort_name ?? 'your class' }}</strong></p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @forelse(($entries ?? collect()) as $entry)
                <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-xs flex items-center justify-between hover:bg-slate-50/70 transition">
                    <div class="flex items-center gap-4">
                        <div class="bg-indigo-50 text-indigo-700 h-12 w-12 rounded-xl flex items-center justify-center font-bold text-sm tracking-wide shrink-0">
                            {{ substr($entry->day, 0, 3) }}
                        </div>
                        <div>
                            <h4 class="font-bold text-slate-900 text-base">{{ $entry->subject }}</h4>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Period {{ $entry->period }} at <strong class="font-mono text-slate-700 font-semibold">{{ \Carbon\Carbon::parse($entry->start_time)->format('H:i') }}</strong>
                                @if($entry->teacher)
                                    — {{ $entry->teacher->name }}
                                @endif
                            </p>
                        </div>
                    </div>
                </div>
            @empty
                @forelse(($classes ?? collect()) as $class)
                <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-xs flex items-center justify-between hover:bg-slate-50/70 transition">
                    <div class="flex items-center gap-4">
                        <div class="bg-indigo-50 text-indigo-700 h-12 w-12 rounded-xl flex items-center justify-center font-bold text-sm tracking-wide shrink-0">
                            {{ substr($class->assigned_day, 0, 3) }}
                        </div>
                        <div>
                            <h4 class="font-bold text-slate-900 text-base">{{ $class->subject ?? 'Class Session' }}</h4>
                            <p class="text-xs text-slate-500 mt-0.5">Assigned time: <strong class="font-mono text-slate-700 font-semibold">{{ $class->assigned_time }}</strong></p>
                        </div>
                    </div>
                </div>
                @empty
                <div class="col-span-full text-center py-16 bg-white border border-slate-200 rounded-2xl text-slate-400">
                    <p class="font-medium text-base text-slate-600">No timetable published yet</p>
                    <p class="text-xs text-slate-400 mt-1">Your class schedule will appear here after admin imports from UniTime.</p>
                </div>
                @endforelse
            @endforelse
        </div>
    </main>
</body>
</html>
