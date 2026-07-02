<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('app.name') }} — @yield('title')</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="bg-gray-50 font-sans">
<div class="flex min-h-screen">

    {{-- SIDEBAR --}}
    <div class="w-56 bg-slate-800 min-h-screen flex flex-col">
        <div class="p-5 border-b border-slate-700">
            <div class="text-white font-bold text-base">Rivervale</div>
            <div class="text-slate-400 text-xs mt-1">Timetabling System</div>
        </div>
        <nav class="py-3 flex-1">
            <a href="/dashboard" class="flex items-center gap-3 px-5 py-2.5 text-sm {{ request()->is('dashboard') ? 'text-sky-400 bg-slate-700 border-l-2 border-sky-400' : 'text-slate-400 hover:text-white hover:bg-slate-700' }}">
                <i class="fas fa-home w-4"></i> Dashboard
            </a>
            <a href="/timetable" class="flex items-center gap-3 px-5 py-2.5 text-sm {{ request()->is('timetable*') ? 'text-sky-400 bg-slate-700 border-l-2 border-sky-400' : 'text-slate-400 hover:text-white hover:bg-slate-700' }}">
                <i class="fas fa-calendar w-4"></i> Timetable
            </a>
            <a href="/relief" class="flex items-center gap-3 px-5 py-2.5 text-sm {{ request()->is('relief*') ? 'text-sky-400 bg-slate-700 border-l-2 border-sky-400' : 'text-slate-400 hover:text-white hover:bg-slate-700' }}">
                <i class="fas fa-exchange-alt w-4"></i> E-Relief
            </a>
            <a href="/leave" class="flex items-center gap-3 px-5 py-2.5 text-sm {{ request()->is('leave*') ? 'text-sky-400 bg-slate-700 border-l-2 border-sky-400' : 'text-slate-400 hover:text-white hover:bg-slate-700' }}">
                <i class="fas fa-clipboard w-4"></i> Leave
            </a>
            <a href="/teachers" class="flex items-center gap-3 px-5 py-2.5 text-sm {{ request()->is('teachers*') ? 'text-sky-400 bg-slate-700 border-l-2 border-sky-400' : 'text-slate-400 hover:text-white hover:bg-slate-700' }}">
                <i class="fas fa-users w-4"></i> Teachers
            </a>
            <a href="/notifications" class="flex items-center gap-3 px-5 py-2.5 text-sm {{ request()->is('notifications*') ? 'text-sky-400 bg-slate-700 border-l-2 border-sky-400' : 'text-slate-400 hover:text-white hover:bg-slate-700' }}">
                <i class="fas fa-bell w-4"></i> Notifications
                <span class="ml-auto bg-red-500 text-white text-xs px-1.5 py-0.5 rounded-full">5</span>
            </a>
        </nav>
        <div class="p-4 border-t border-slate-700">
            <div class="text-slate-400 text-xs">Logged in as</div>
            <div class="text-white text-sm font-medium mt-0.5">Admin</div>
        </div>
    </div>

    {{-- MAIN --}}
    <div class="flex-1 flex flex-col">
        <div class="bg-white border-b border-gray-200 px-6 py-3 flex items-center justify-between">
            <h1 class="text-base font-semibold text-gray-800">@yield('title')</h1>
            <div class="flex items-center gap-3">
                <span class="text-xs text-gray-400">{{ now()->format('l, d M Y') }}</span>
                <div class="w-8 h-8 rounded-full bg-blue-500 text-white text-xs font-semibold flex items-center justify-center">AD</div>
            </div>
        </div>

        <div class="p-6 flex-1">
            @if(session('success'))
            <div class="mb-4 bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg text-sm flex items-center gap-2">
                <i class="fas fa-check-circle"></i> {{ session('success') }}
            </div>
            @endif
            @yield('content')
        </div>
    </div>
</div>
</body>
</html>
