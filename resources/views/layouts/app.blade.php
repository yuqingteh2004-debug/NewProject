<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('app.name') }} - @yield('title')</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="bg-slate-50 min-h-screen text-slate-800">
@php
    $user = auth()->user();
    $isAdmin = $user && ($user->isAdmin() || $user->isKP());
    $isTeacher = $user && $user->isTeacher();
    $isStudent = $user && $user->isStudent();
@endphp

    <nav class="bg-white border-b border-slate-200 px-6 py-4 flex justify-between items-center shadow-xs">
        <div class="flex items-center gap-3">
            <div class="bg-indigo-600 text-white p-2 rounded-lg font-bold text-xl tracking-tight">R</div>
            <div>
                <h1 class="text-lg font-bold text-slate-900">
                    @if($isAdmin)
                        Rivervale Admin Console
                    @elseif($isStudent)
                        Student Access Station
                    @else
                        Faculty Terminal
                    @endif
                </h1>
                <p class="text-xs text-slate-500">Rivervale Academic Management</p>
            </div>
        </div>

        <div class="flex items-center gap-4">
            <nav class="hidden sm:flex items-center gap-1 mr-2">
                @if($isAdmin)
                    <a href="/dashboard" class="text-xs font-semibold {{ request()->is('dashboard') ? 'text-indigo-700 bg-indigo-50' : 'text-slate-600 hover:bg-slate-100' }} px-3 py-2 rounded-lg transition">Dashboard</a>
                    <a href="/timetable" class="text-xs font-semibold {{ request()->is('timetable*') ? 'text-indigo-700 bg-indigo-50' : 'text-slate-600 hover:bg-slate-100' }} px-3 py-2 rounded-lg transition">Timetable</a>
                    <a href="/leave/admin" class="text-xs font-semibold {{ request()->is('leave*') ? 'text-indigo-700 bg-indigo-50' : 'text-slate-600 hover:bg-slate-100' }} px-3 py-2 rounded-lg transition">Leave</a>
                    <a href="/relief" class="text-xs font-semibold {{ request()->is('relief*') ? 'text-indigo-700 bg-indigo-50' : 'text-slate-600 hover:bg-slate-100' }} px-3 py-2 rounded-lg transition">Relief</a>
                    <a href="/notifications" class="text-xs font-semibold {{ request()->is('notifications*') ? 'text-indigo-700 bg-indigo-50' : 'text-slate-600 hover:bg-slate-100' }} px-3 py-2 rounded-lg transition">Notifications</a>
                @elseif($isTeacher)
                    <a href="/timetable" class="text-xs font-semibold {{ request()->is('timetable*') ? 'text-indigo-700 bg-indigo-50' : 'text-slate-600 hover:bg-slate-100' }} px-3 py-2 rounded-lg transition">Timetable</a>
                    <a href="/leave" class="text-xs font-semibold {{ request()->is('leave*') ? 'text-indigo-700 bg-indigo-50' : 'text-slate-600 hover:bg-slate-100' }} px-3 py-2 rounded-lg transition">Leave</a>
                    <a href="/relief" class="text-xs font-semibold {{ request()->is('relief*') ? 'text-indigo-700 bg-indigo-50' : 'text-slate-600 hover:bg-slate-100' }} px-3 py-2 rounded-lg transition">My Relief</a>
                @elseif($isStudent)
                    <a href="/timetable" class="text-xs font-semibold {{ request()->is('timetable*') ? 'text-indigo-700 bg-indigo-50' : 'text-slate-600 hover:bg-slate-100' }} px-3 py-2 rounded-lg transition">Timetable</a>
                @endif
            </nav>

            <span class="text-sm font-medium text-slate-600">
                @if($isAdmin)
                    Admin: {{ $user->name ?? 'Administrator' }}
                @elseif($isStudent)
                    Student: {{ $user->name ?? 'Student' }}
                @else
                    Instructor: {{ $user->name ?? 'Teacher' }}
                @endif
            </span>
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

        @yield('content')
    </main>
</body>
</html>
