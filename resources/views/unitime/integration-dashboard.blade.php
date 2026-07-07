@extends('layouts.app')
@section('title', 'UniTime Control Center')
@section('content')

<div class="mb-8">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h2 class="text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                <i class="fa-solid fa-circle-nodes text-indigo-600"></i> UniTime Control Center
            </h2>
            <p class="text-sm text-slate-500 mt-1">Manage solver credentials, monitor background jobs, review draft schedules, and publish active timetables.</p>
        </div>
        <div class="flex gap-2">
            <a href="/timetable" class="bg-slate-100 text-slate-700 px-4 py-2.5 rounded-xl text-sm font-semibold hover:bg-slate-200 transition flex items-center gap-2">
                <i class="fa-solid fa-calendar-days"></i> Active Timetable
            </a>
        </div>
    </div>
</div>

<!-- Tabs Navigation -->
<div class="bg-white border border-slate-200 rounded-2xl p-2 shadow-xs mb-6 flex flex-wrap gap-1">
    <button onclick="switchTab('sync-tab')" id="sync-tab-btn" class="tab-btn active px-4 py-2 rounded-xl text-sm font-bold transition flex items-center gap-2">
        <i class="fa-solid fa-gauge-high"></i> Sync Dashboard
    </button>
    <button onclick="switchTab('version-tab')" id="version-tab-btn" class="tab-btn px-4 py-2 rounded-xl text-sm font-bold transition flex items-center gap-2">
        <i class="fa-solid fa-code-branch"></i> Version History
    </button>
    <button onclick="switchTab('history-tab')" id="history-tab-btn" class="tab-btn px-4 py-2 rounded-xl text-sm font-bold transition flex items-center gap-2">
        <i class="fa-solid fa-clock-rotate-left"></i> Sync History Log
    </button>
    <button onclick="switchTab('settings-tab')" id="settings-tab-btn" class="tab-btn px-4 py-2 rounded-xl text-sm font-bold transition flex items-center gap-2">
        <i class="fa-solid fa-sliders"></i> Integration Settings
    </button>
</div>

<!-- TAB 1: SYNC DASHBOARD -->
<div id="sync-tab" class="tab-content">
    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 mb-6">
        @foreach([
            ['label' => 'Teachers', 'value' => $stats['teachers'] ?? 0, 'icon' => 'fa-chalkboard-user', 'color' => 'text-blue-600 bg-blue-50 border-blue-100'],
            ['label' => 'Rooms', 'value' => $stats['rooms'] ?? 0, 'icon' => 'fa-building', 'color' => 'text-emerald-600 bg-emerald-50 border-emerald-100'],
            ['label' => 'Classes', 'value' => $stats['classes'] ?? 0, 'icon' => 'fa-book-open', 'color' => 'text-indigo-600 bg-indigo-50 border-indigo-100'],
            ['label' => 'Active Schedule Rows', 'value' => $stats['timetables'] ?? 0, 'icon' => 'fa-calendar-check', 'color' => 'text-amber-600 bg-amber-50 border-amber-100'],
        ] as $card)
            <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-xs flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ $card['label'] }}</p>
                    <p class="text-3xl font-black text-slate-900 mt-2">{{ $card['value'] }}</p>
                </div>
                <div class="w-12 h-12 rounded-xl border flex items-center justify-center text-lg {{ $card['color'] }}">
                    <i class="fa-solid {{ $card['icon'] }}"></i>
                </div>
            </div>
        @endforeach
    </div>

    @if(!empty($validation['conflicts']) || !empty($validation['unassignedClasses']))
        <div class="bg-amber-50 border-l-4 border-amber-500 p-5 rounded-r-2xl mb-6">
            <h4 class="font-bold text-amber-900 flex items-center gap-2 text-sm">
                <i class="fa-solid fa-triangle-exclamation text-amber-600 text-lg"></i> Active Timetable Validation Warnings
            </h4>
            <div class="mt-3 text-xs text-amber-800 space-y-2">
                @foreach($validation['conflicts'] as $conflict)
                    <div class="flex items-center gap-2 bg-white/40 px-3 py-1.5 rounded-lg border border-amber-200">
                        <i class="fa-solid fa-circle-exclamation text-amber-500"></i> {{ $conflict }}
                    </div>
                @endforeach
                @foreach($validation['unassignedClasses'] as $unassigned)
                    <div class="flex items-center gap-2 bg-white/40 px-3 py-1.5 rounded-lg border border-amber-200">
                        <i class="fa-solid fa-circle-question text-amber-500"></i> {{ $unassigned }}
                    </div>
                @endforeach
            </div>
        </div>
    @else
        <div class="bg-emerald-50 border-l-4 border-emerald-500 p-4 rounded-r-2xl mb-6 text-sm font-semibold text-emerald-800 flex items-center gap-2">
            <i class="fa-solid fa-circle-check text-emerald-600 text-lg"></i> Live timetable has zero conflicts and is fully allocated!
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <!-- Automation Trigger -->
        <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-xs flex flex-col justify-between">
            <div>
                <h3 class="text-lg font-bold text-slate-900 flex items-center gap-2">
                    <i class="fa-solid fa-rotate text-indigo-600"></i> Automated Sync Trigger
                </h3>
                <p class="text-sm text-slate-500 mt-2">
                    Trigger the full programmatic synchronization loop. Laravel will compile and export rooms, teachers, and offerings to UniTime, fetch the calculated class meetings, and stage a draft version for your review.
                </p>
                <div class="mt-4 bg-slate-50 p-4 border border-slate-150 rounded-xl space-y-2 text-xs text-slate-600">
                    <div class="flex justify-between"><span>Auto-Sync Status:</span> <span class="font-bold {{ ($settings['unitime_auto_sync'] ?? '0') === '1' ? 'text-emerald-600' : 'text-slate-500' }}">{{ ($settings['unitime_auto_sync'] ?? '0') === '1' ? 'ACTIVE' : 'DISABLED' }}</span></div>
                    <div class="flex justify-between"><span>Sync Schedule:</span> <span class="font-bold text-slate-800 uppercase">{{ $settings['unitime_sync_frequency'] ?? 'daily' }}</span></div>
                </div>
            </div>
            <form action="{{ route('unitime.sync-now') }}" method="POST" class="mt-6">
                @csrf
                <button type="submit" class="w-full bg-indigo-600 text-white font-bold px-4 py-3 rounded-xl hover:bg-indigo-700 transition flex items-center justify-center gap-2 cursor-pointer shadow-xs">
                    <i class="fa-solid fa-arrows-spin"></i> Trigger Sync Now
                </button>
            </form>
        </div>

        <!-- Manual File Upload -->
        <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-xs flex flex-col justify-between">
            <div>
                <h3 class="text-lg font-bold text-slate-900 flex items-center gap-2">
                    <i class="fa-solid fa-file-import text-indigo-600"></i> Manual XML Data Exchange
                </h3>
                <p class="text-sm text-slate-500 mt-2">
                    If you have exported a timetable XML structure manually from the UniTime dashboard, you can load it directly to Rivervale. The file will be parsed and stored as a Draft version without overwriting active schedules.
                </p>
            </div>
            <form action="{{ route('unitime.import') }}" method="POST" enctype="multipart/form-data" class="mt-6 space-y-3">
                @csrf
                <div class="flex items-center justify-center w-full">
                    <label class="flex flex-col items-center justify-center w-full h-24 border-2 border-slate-200 border-dashed rounded-xl cursor-pointer bg-slate-50 hover:bg-slate-100/50 transition">
                        <div class="flex flex-col items-center justify-center pt-3 pb-3">
                            <i class="fa-solid fa-cloud-arrow-up text-slate-400 text-xl mb-1"></i>
                            <p class="text-xs text-slate-500 font-bold">Click to select timetable.xml</p>
                        </div>
                        <input type="file" name="timetable_xml" accept=".xml" class="hidden" required onchange="updateFileName(this)">
                    </label>
                </div>
                <div id="file-name-display" class="text-xs text-slate-500 text-center font-semibold italic hidden"></div>
                <button type="submit" class="w-full bg-slate-800 text-white font-bold px-4 py-3 rounded-xl hover:bg-slate-950 transition flex items-center justify-center gap-2 cursor-pointer shadow-xs">
                    <i class="fa-solid fa-upload"></i> Upload & Stage XML
                </button>
            </form>
        </div>
    </div>
</div>

<!-- TAB 2: VERSION HISTORY -->
<div id="version-tab" class="tab-content hidden">
    <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-xs">
        <div class="px-6 py-4 border-b border-slate-100 flex justify-between items-center bg-slate-50">
            <h3 class="text-sm font-black uppercase tracking-wider text-slate-500">Staged Schedules</h3>
            <span class="bg-indigo-50 border border-indigo-100 text-indigo-700 text-xs font-bold px-3 py-1 rounded-full">{{ $versions->count() }} Versions</span>
        </div>
        
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-100 text-slate-400 font-bold text-xs uppercase">
                        <th class="px-6 py-4">Version Name</th>
                        <th class="px-6 py-4">Source</th>
                        <th class="px-6 py-4">Session metadata</th>
                        <th class="px-6 py-4">Classes count</th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-150">
                    @forelse($versions as $version)
                        <tr class="hover:bg-slate-50/50">
                            <td class="px-6 py-4 font-bold text-slate-950">
                                {{ $version->version_name }}
                                <p class="text-xs text-slate-400 font-medium mt-0.5">{{ $version->created_at->format('d M Y, h:i A') }}</p>
                            </td>
                            <td class="px-6 py-4">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold border {{ $version->source === 'unitime' ? 'bg-indigo-50 text-indigo-700 border-indigo-100' : 'bg-amber-50 text-amber-700 border-amber-100' }}">
                                    <i class="fa-solid {{ $version->source === 'unitime' ? 'fa-microchip' : 'fa-hand-pointer' }}"></i>
                                    {{ $version->source === 'unitime' ? 'UniTime API' : 'Manual Upload' }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-slate-600 text-xs">
                                {{ $version->description }}
                            </td>
                            <td class="px-6 py-4 font-bold text-slate-800">
                                {{ $version->entries_count }} meetings
                            </td>
                            <td class="px-6 py-4">
                                @if($version->status === 'published')
                                    <span class="bg-emerald-100 text-emerald-800 px-3 py-1 rounded-full text-xs font-black tracking-wide border border-emerald-200">ACTIVE</span>
                                @elseif($version->status === 'draft')
                                    <span class="bg-slate-100 text-slate-600 px-3 py-1 rounded-full text-xs font-bold border border-slate-200">DRAFT</span>
                                @else
                                    <span class="bg-slate-50 text-slate-400 px-3 py-1 rounded-full text-xs font-bold border border-slate-150">ARCHIVED</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('unitime.versions.preview', $version->id) }}" class="text-xs font-bold bg-slate-100 hover:bg-slate-200 text-slate-700 px-3 py-2 rounded-lg transition">
                                        Preview
                                    </a>

                                    @if($version->status !== 'published')
                                        <form action="{{ route('unitime.versions.publish', $version->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to publish this schedule? It will overwrite the active timetable.');">
                                            @csrf
                                            <button type="submit" class="text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-2 rounded-lg transition cursor-pointer">
                                                Publish
                                            </button>
                                        </form>

                                        <form action="{{ route('unitime.versions.delete', $version->id) }}" method="POST" onsubmit="return confirm('Delete this staged version?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-bold bg-rose-50 hover:bg-rose-100 text-rose-600 px-3 py-2 rounded-lg transition cursor-pointer">
                                                Delete
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-12 text-slate-400">
                                <i class="fa-solid fa-receipt text-3xl text-slate-200 mb-3 block"></i>
                                No scheduled versions are currently recorded.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- TAB 3: SYNC HISTORY -->
<div id="history-tab" class="tab-content hidden">
    <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-xs">
        <div class="px-6 py-4 border-b border-slate-100 flex justify-between items-center bg-slate-50">
            <h3 class="text-sm font-black uppercase tracking-wider text-slate-500">Operation Logs</h3>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-100 text-slate-400 font-bold text-xs uppercase">
                        <th class="px-6 py-4">Job ID</th>
                        <th class="px-6 py-4">Type</th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4">Records</th>
                        <th class="px-6 py-4">Triggered By</th>
                        <th class="px-6 py-4">Timestamp</th>
                        <th class="px-6 py-4">Outcome details</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-150">
                    @forelse($syncHistory as $log)
                        <tr class="hover:bg-slate-50/50">
                            <td class="px-6 py-4 font-mono text-xs text-slate-500">#{{ str_pad($log->id, 5, '0', STR_PAD_LEFT) }}</td>
                            <td class="px-6 py-4 font-bold text-slate-800 uppercase text-xs">{{ $log->sync_type }}</td>
                            <td class="px-6 py-4">
                                @if($log->status === 'success')
                                    <span class="bg-emerald-100 border border-emerald-200 text-emerald-800 px-2 py-0.5 rounded-full text-xs font-bold">SUCCESS</span>
                                @elseif($log->status === 'running')
                                    <span class="bg-blue-100 border border-blue-200 text-blue-800 px-2 py-0.5 rounded-full text-xs font-bold flex items-center gap-1.5 w-max">
                                        <i class="fa-solid fa-spinner animate-spin"></i> RUNNING
                                    </span>
                                @else
                                    <span class="bg-rose-100 border border-rose-200 text-rose-800 px-2 py-0.5 rounded-full text-xs font-bold">FAILED</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 font-semibold text-slate-700">{{ $log->records_count }} items</td>
                            <td class="px-6 py-4 text-slate-600 text-xs">{{ $log->initiated_by }}</td>
                            <td class="px-6 py-4 text-slate-500 text-xs">{{ $log->created_at->format('d M Y, h:i:s A') }}</td>
                            <td class="px-6 py-4 text-xs">
                                @if($log->status === 'failed')
                                    <p class="text-rose-600 font-semibold max-w-xs truncate" title="{{ $log->error_message }}">{{ $log->error_message }}</p>
                                @else
                                    <p class="text-slate-500 max-w-xs truncate" title="{{ $log->details['message'] ?? '' }}">{{ $log->details['message'] ?? 'Synchronization completed normally.' }}</p>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-12 text-slate-400">
                                <i class="fa-solid fa-list text-3xl text-slate-200 mb-3 block"></i>
                                No synchronization events logged.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <div class="px-6 py-4 border-t border-slate-100">
            {{ $syncHistory->links() }}
        </div>
    </div>
</div>

<!-- TAB 4: INTEGRATION SETTINGS -->
<div id="settings-tab" class="tab-content hidden">
    <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-xs">
        <div class="px-6 py-4 border-b border-slate-100 flex justify-between items-center bg-slate-50">
            <h3 class="text-sm font-black uppercase tracking-wider text-slate-500">Connection Parameters</h3>
        </div>

        <form id="settings-form" action="{{ route('unitime.settings.save') }}" method="POST" class="p-6 space-y-6">
            @csrf

            <!-- Connection Diagnostic Banner -->
            <div id="diagnostic-banner" class="hidden p-4 rounded-xl border flex items-start gap-3">
                <div id="diagnostic-icon" class="text-lg"></div>
                <div>
                    <h5 id="diagnostic-title" class="font-bold text-sm"></h5>
                    <p id="diagnostic-desc" class="text-xs mt-1"></p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Endpoint -->
                <div class="space-y-2">
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">UniTime Server URL</label>
                    <input type="url" name="unitime_url" value="{{ $settings['unitime_url'] ?? 'http://localhost:8080/UniTime' }}" class="w-full border border-slate-250 rounded-xl px-4 py-2.5 text-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500" required>
                    <p class="text-xs text-slate-400">Typically format: http://[host]:[port]/UniTime</p>
                </div>

                <!-- Session ID / Term -->
                <div class="space-y-2">
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Academic Session Term</label>
                    <input type="text" name="unitime_term" value="{{ $settings['unitime_term'] ?? '2024-Spring' }}" class="w-full border border-slate-250 rounded-xl px-4 py-2.5 text-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500" required>
                    <p class="text-xs text-slate-400">Must match the exact term identifier in UniTime (e.g. 2024-Spring)</p>
                </div>

                <!-- API Credentials -->
                <div class="space-y-2">
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Username</label>
                    <input type="text" name="unitime_username" value="{{ $settings['unitime_username'] ?? 'admin' }}" class="w-full border border-slate-250 rounded-xl px-4 py-2.5 text-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500" required>
                </div>

                <div class="space-y-2">
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Password</label>
                    <input type="password" name="unitime_password" value="{{ $settings['unitime_password'] ?? 'admin' }}" class="w-full border border-slate-250 rounded-xl px-4 py-2.5 text-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500" required>
                </div>

                <!-- Year and Campus metadata for XML -->
                <div class="space-y-2">
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Academic Session Year</label>
                    <input type="number" name="unitime_year" value="{{ $settings['unitime_year'] ?? '2024' }}" class="w-full border border-slate-250 rounded-xl px-4 py-2.5 text-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500" required>
                </div>

                <div class="space-y-2">
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Campus Identifier</label>
                    <input type="text" name="unitime_campus" value="{{ $settings['unitime_campus'] ?? 'RivervalePS' }}" class="w-full border border-slate-250 rounded-xl px-4 py-2.5 text-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500" required>
                </div>

                <!-- Sync Control -->
                <div class="space-y-2">
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Scheduler Sync Frequency</label>
                    <select name="unitime_sync_frequency" class="w-full border border-slate-250 rounded-xl px-4 py-2.5 text-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500">
                        <option value="hourly" {{ ($settings['unitime_sync_frequency'] ?? 'daily') === 'hourly' ? 'selected' : '' }}>Hourly Check</option>
                        <option value="daily" {{ ($settings['unitime_sync_frequency'] ?? 'daily') === 'daily' ? 'selected' : '' }}>Daily Check (Midnight)</option>
                    </select>
                </div>

                <!-- Checkbox auto sync toggle -->
                <div class="flex items-center h-full pt-6">
                    <label class="inline-flex items-center gap-2.5 cursor-pointer">
                        <input type="checkbox" name="unitime_auto_sync" value="1" {{ ($settings['unitime_auto_sync'] ?? '0') === '1' ? 'checked' : '' }} class="w-4.5 h-4.5 border border-slate-350 rounded-md text-indigo-600 focus:ring-indigo-500">
                        <span class="text-sm font-semibold text-slate-700">Enable Background Automated Sync</span>
                    </label>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex flex-col sm:flex-row justify-between items-center gap-3">
                <button type="button" onclick="runConnectionTest()" id="test-conn-btn" class="w-full sm:w-auto bg-slate-100 text-slate-700 font-bold px-5 py-3 rounded-xl hover:bg-slate-200 transition flex items-center justify-center gap-2 cursor-pointer border border-slate-200">
                    <i class="fa-solid fa-network-wired"></i> Test Connection
                </button>
                <button type="submit" class="w-full sm:w-auto bg-indigo-600 text-white font-bold px-6 py-3 rounded-xl hover:bg-indigo-700 transition flex items-center justify-center gap-2 cursor-pointer shadow-sm">
                    <i class="fa-solid fa-floppy-disk"></i> Save Credentials
                </button>
            </div>
        </form>
    </div>
</div>

<style>
    .tab-btn {
        color: #64748b;
        background: transparent;
    }
    .tab-btn:hover {
        background-color: #f8fafc;
        color: #334155;
    }
    .tab-btn.active {
        background-color: #4f46e5;
        color: #ffffff;
    }
</style>

<script>
    function switchTab(tabId) {
        // Hide all tab contents
        document.querySelectorAll('.tab-content').forEach(function(el) {
            el.classList.add('hidden');
        });
        
        // Remove active class from buttons
        document.querySelectorAll('.tab-btn').forEach(function(el) {
            el.classList.remove('active');
        });
        
        // Show current tab & set button active
        document.getElementById(tabId).classList.remove('hidden');
        document.getElementById(tabId + '-btn').classList.add('active');

        // Update hash in URL
        window.location.hash = tabId;
    }

    // Load active tab from Hash on load
    window.addEventListener('DOMContentLoaded', function() {
        var hash = window.location.hash;
        if (hash) {
            var btn = document.getElementById(hash.substring(1) + '-btn');
            if (btn) {
                switchTab(hash.substring(1));
            }
        }
    });

    function updateFileName(input) {
        var fileNameDisplay = document.getElementById('file-name-display');
        if (input.files && input.files.length > 0) {
            fileNameDisplay.innerText = "Selected: " + input.files[0].name;
            fileNameDisplay.classList.remove('hidden');
        } else {
            fileNameDisplay.classList.add('hidden');
        }
    }

    function runConnectionTest() {
        var btn = document.getElementById('test-conn-btn');
        var banner = document.getElementById('diagnostic-banner');
        var icon = document.getElementById('diagnostic-icon');
        var title = document.getElementById('diagnostic-title');
        var desc = document.getElementById('diagnostic-desc');

        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner animate-spin"></i> Diagnostics Running...';

        // Read values directly from form fields for diagnostic testing
        var form = document.getElementById('settings-form');
        var formData = new FormData(form);

        fetch("{{ route('unitime.test-connection') }}", {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-network-wired"></i> Test Connection';
            
            banner.classList.remove('hidden', 'bg-emerald-50', 'border-emerald-200', 'text-emerald-800', 'bg-rose-50', 'border-rose-200', 'text-rose-800');

            if (data.success) {
                banner.classList.add('bg-emerald-50', 'border-emerald-200', 'text-emerald-800');
                icon.innerHTML = '<i class="fa-solid fa-circle-check text-emerald-600"></i>';
                title.innerText = "Connection Diagnostic Successful";
                desc.innerText = data.message;
            } else {
                banner.classList.add('bg-rose-50', 'border-rose-200', 'text-rose-800');
                icon.innerHTML = '<i class="fa-solid fa-circle-xmark text-rose-600"></i>';
                title.innerText = "Connection Diagnostic Failure";
                desc.innerText = data.message;
            }
        })
        .catch(err => {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-network-wired"></i> Test Connection';
            banner.classList.remove('hidden', 'bg-emerald-50', 'border-emerald-200', 'text-emerald-800');
            banner.classList.add('bg-rose-50', 'border-rose-200', 'text-rose-800');
            icon.innerHTML = '<i class="fa-solid fa-triangle-exclamation text-rose-600"></i>';
            title.innerText = "Diagnostic Exception Error";
            desc.innerText = "Network fetch process failed: " + err.message;
        });
    }
</script>
@endsection
