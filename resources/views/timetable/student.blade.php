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
            <div class="bg-amber-500 text-white p-2 rounded-lg font-bold text-xl tracking-tight">R</div>
            <div>
                <h1 class="text-lg font-bold text-slate-900">Student Access Station</h1>
                <p class="text-xs text-slate-500">Rivervale Institutional Gateway</p>
            </div>
        </div>
        <div class="flex items-center gap-4">
            <div class="text-right hidden sm:block">
                <span class="block text-sm font-medium text-slate-800">{{ Auth::user()->name }}</span>
                <span class="block text-xs font-semibold text-amber-600 uppercase tracking-wider">{{ Auth::user()->cohort_name }}</span>
            </div>
            <form action="/logout" method="POST">
                @csrf
                <button type="submit" class="text-xs font-semibold text-red-600 bg-red-50 hover:bg-red-100 px-3 py-2 rounded-lg transition">Sign Out</button>
            </form>
        </div>
    </nav>

    <main class="max-w-5xl mx-auto p-6 md:p-8">
        <div class="bg-gradient-to-r from-amber-500 to-orange-600 rounded-2xl p-6 text-white shadow-sm mb-8">
            <h2 class="text-xl font-bold">Class Schedule Matrix View</h2>
            <p class="text-amber-100 text-sm mt-1">Displaying finalized runtime distributions for registration cohort block: <strong class="underline font-bold">{{ Auth::user()->cohort_name }}</strong></p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @forelse($classes as $class)
                <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-xs flex items-center justify-between hover:border-amber-300 transition">
                    <div class="flex items-center gap-4">
                        <div class="bg-amber-50 text-amber-700 h-12 w-12 rounded-xl flex items-center justify-center font-bold text-sm tracking-wide shrink-0">
                            {{ substr($class->assigned_day, 0, 3) }}
                        </div>
                        <div>
                            <h4 class="font-bold text-slate-900 text-base">{{ $class->subject_name ?? 'Class Session' }}</h4>
                            <p class="text-xs text-slate-500 mt-0.5">Timeline Segment Block: <strong class="font-mono text-slate-700 font-semibold">{{ $class->assigned_time }}</strong></p>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-span-full text-center py-16 bg-white border border-slate-200 rounded-2xl text-slate-400">
                    <p class="font-medium text-base text-slate-600">Schedule Compilation Pending</p>
                    <p class="text-xs text-slate-400 mt-1">Administrative processing rules are currently validating conflicts. Please review later.</p>
                </div>
            @endforelse
        </div>
    </main>
</body>
</html>
