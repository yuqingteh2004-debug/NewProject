<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Rivervale Portal - Instructor Personnel</title>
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
                <a href="/timetable" class="text-xs font-semibold text-indigo-700 bg-indigo-50 px-3 py-2 rounded-lg">Timetable</a>
                <a href="/leave" class="text-xs font-semibold text-slate-600 hover:bg-slate-100 px-3 py-2 rounded-lg transition">Leave</a>
                <a href="/relief" class="text-xs font-semibold text-slate-600 hover:bg-slate-100 px-3 py-2 rounded-lg transition">My Relief</a>
            </nav>
            <span class="text-sm font-medium text-slate-600">Instructor: {{ Auth::user()->name }}</span>
            <form action="/logout" method="POST">
                @csrf
                <button type="submit" class="text-xs font-semibold text-red-600 bg-red-50 hover:bg-red-100 px-3 py-2 rounded-lg transition">Sign Out</button>
            </form>
        </div>
    </nav>

    <main class="max-w-7xl mx-auto p-6 md:p-8">
        <div class="mb-6">
            <h2 class="text-xl font-bold text-slate-900">Your Allocated Academic Blocks</h2>
            <p class="text-sm text-slate-500">Showing optimized assignment loads calculated through central resource constraints.</p>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-xs">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-xs font-bold uppercase tracking-wider text-slate-500">
                        <th class="p-4">Cohort Stream</th>
                        <th class="p-4">Subject Block</th>
                        <th class="p-4">Day</th>
                        <th class="p-4">Assigned Period Time</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse(($entries ?? collect()) as $entry)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="p-4 font-semibold text-slate-900">{{ $entry->schoolClass->class_name ?? 'Class' }}</td>
                            <td class="p-4 text-slate-600">{{ $entry->subject }}</td>
                            <td class="p-4"><span class="bg-indigo-50 text-indigo-700 px-2.5 py-1 rounded-md text-xs font-semibold">{{ $entry->day }}</span></td>
                            <td class="p-4 font-mono font-medium text-slate-800">P{{ $entry->period }} {{ \Carbon\Carbon::parse($entry->start_time)->format('H:i') }}</td>
                        </tr>
                    @empty
                        @forelse(($classes ?? collect()) as $class)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="p-4 font-semibold text-slate-900">{{ $class->class_name }}</td>
                            <td class="p-4 text-slate-600">{{ $class->subject ?? 'Subject' }}</td>
                            <td class="p-4"><span class="bg-indigo-50 text-indigo-700 px-2.5 py-1 rounded-md text-xs font-semibold">{{ $class->assigned_day }}</span></td>
                            <td class="p-4 font-mono font-medium text-slate-800">{{ $class->assigned_time }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="text-center py-12 text-slate-400 font-medium">No timetable assigned to you yet.</td>
                        </tr>
                        @endforelse
                    @endforelse
                </tbody>
            </table>
        </div>
    </main>
</body>
</html>
