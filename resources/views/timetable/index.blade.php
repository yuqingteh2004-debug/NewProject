<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rivervale Primary School - Timetable</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<body class="bg-gray-100 font-sans p-8">

    <div class="max-w-6xl mx-auto bg-white rounded-xl shadow-md p-6">
        
        <div class="flex justify-between items-center mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">Rivervale Primary School</h1>
                <p class="text-sm text-gray-500">Live UniTime Schedule Engine Integration</p>
            </div>
            <div class="flex gap-2">
                <a href="/timetable/sync-live" class="bg-emerald-600 text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-emerald-700 transition">
                    Sync with Live UniTime
                </a>
                <a href="/timetable/export" target="_blank" class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-blue-700 transition">
                    View Export JSON Data
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="mb-6 p-4 bg-emerald-100 border-l-4 border-emerald-500 text-emerald-700 rounded-r-xl font-medium shadow-sm">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="mb-6 p-4 bg-rose-100 border-l-4 border-rose-500 text-rose-700 rounded-r-xl font-medium shadow-sm">
                {{ session('error') }}
            </div>
        @endif

        <h2 class="text-lg font-semibold text-gray-700 mb-4">Active Weekly Slots Assigned</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach($classes as $class)
                <div class="p-4 border rounded-xl {{ $class->assigned_day ? 'bg-green-50 border-green-200' : 'bg-amber-50 border-amber-200' }}">
                    <div class="flex justify-between items-start">
                        <div>
                            <h3 class="font-bold text-gray-800">{{ $class->class_name }}</h3>
                            <p class="text-xs text-gray-600">Teacher: {{ $class->teacher->name }}</p>
                            <p class="text-xs text-gray-600">Location: {{ $class->room->room_number }} (Cap: {{ $class->room->capacity }})</p>
                            <p class="text-xs font-semibold text-blue-600 mt-1">Required Periods: {{ $class->number_of_slots }} slots</p>
                        </div>
                        
                        <div class="text-right">
                            @if($class->assigned_day)
                                <span class="bg-green-600 text-white text-xs px-2.5 py-1 rounded-full font-bold uppercase">Scheduled</span>
                                <p class="text-sm font-bold text-gray-800 mt-2">{{ $class->assigned_day }}</p>
                                <p class="text-xs text-gray-600">{{ $class->assigned_time }}</p>
                            @else
                                <span class="bg-amber-500 text-white text-xs px-2.5 py-1 rounded-full font-bold uppercase block text-center">Awaiting UniTime</span>
                                <p class="text-xs italic text-gray-400 mt-2">Not yet scheduled</p>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

</body>
</html>
