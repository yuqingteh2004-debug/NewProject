<?php

namespace App\Http\Controllers;

use App\Models\Teacher;
use App\Models\Room;
use App\Models\SchoolClass;
use App\Models\SystemNotification;
use App\Models\Timetable;
use App\Models\TimetableVersion;
use App\Models\TimetableVersionEntry;
use App\Models\UniTimeSetting;
use App\Models\UniTimeSyncHistory;
use App\Services\UniTimeXmlService;
use App\Services\UniTimeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Artisan;

class UniTimeIntegrationController extends Controller
{
    protected $xmlService;
    protected $unitimeService;

    public function __construct(UniTimeXmlService $xmlService, UniTimeService $unitimeService)
    {
        $this->xmlService = $xmlService;
        $this->unitimeService = $unitimeService;
        $this->middleware('auth');
    }

    /**
     * Show tabbed integration control center dashboard
     */
    public function dashboard()
    {
        // 1. Fetch Stats
        $stats = [
            'teachers' => Teacher::count(),
            'rooms' => Room::count(),
            'classes' => SchoolClass::count(),
            'timetables' => Timetable::count(),
        ];

        // 2. Fetch Settings
        $settings = UniTimeSetting::pluck('value', 'key')->toArray();

        // 3. Fetch Sync History (latest 10 entries)
        $syncHistory = UniTimeSyncHistory::latest()->paginate(10, ['*'], 'sync_page');

        // 4. Fetch Timetable Versions
        $versions = TimetableVersion::withCount('entries')->latest()->get();

        // 5. Active validation
        $validation = [
            'conflicts' => $this->findConflicts(),
            'unassignedClasses' => $this->findUnassignedClasses(),
        ];

        return view('unitime.integration-dashboard', compact('stats', 'settings', 'syncHistory', 'versions', 'validation'));
    }

    /**
     * Save dynamic settings
     */
    public function saveSettings(Request $request)
    {
        $validated = $request->validate([
            'unitime_url' => 'required|url',
            'unitime_username' => 'required|string',
            'unitime_password' => 'required|string',
            'unitime_term' => 'required|string',
            'unitime_year' => 'required|numeric',
            'unitime_campus' => 'required|string',
            'unitime_auto_sync' => 'nullable|boolean',
            'unitime_sync_frequency' => 'required|in:hourly,daily',
        ]);

        try {
            foreach ($validated as $key => $value) {
                // Handle checkbox fallback
                if ($key === 'unitime_auto_sync') {
                    $value = $value ? '1' : '0';
                }
                UniTimeSetting::updateOrCreate(
                    ['key' => $key],
                    ['value' => $value]
                );
            }

            // Also check for auto_sync checkbox being empty
            if (!isset($validated['unitime_auto_sync'])) {
                UniTimeSetting::updateOrCreate(
                    ['key' => 'unitime_auto_sync'],
                    ['value' => '0']
                );
            }

            return redirect()->route('unitime.dashboard')->with('success', 'UniTime settings updated successfully.');
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to save settings: ' . $e->getMessage());
        }
    }

    /**
     * Test connection to UniTime server
     */
    public function testConnection()
    {
        // Re-instantiate service to pick up unsaved request changes or use current DB state
        $service = new UniTimeService();
        
        // If query parameters are provided, override settings temporarily for the test
        if (request()->has('unitime_url')) {
            $service->baseUrl = request('unitime_url');
            $service->username = request('unitime_username');
            $service->password = request('unitime_password');
            $service->term = request('unitime_term');
        }

        $result = $service->testConnection();

        return response()->json($result);
    }

    /**
     * Trigger immediate background programmatic sync
     */
    public function syncNow()
    {
        try {
            // Programmatically call unitime:sync with force
            $exitCode = Artisan::call('unitime:sync', ['--force' => true]);

            if ($exitCode === 0) {
                return redirect()->route('unitime.dashboard')->with('success', 'UniTime synchronization completed successfully! Check the Version History tab for the new draft.');
            } else {
                $output = Artisan::output();
                return redirect()->route('unitime.dashboard')->with('error', 'Synchronization failed: ' . $output);
            }
        } catch (\Exception $e) {
            return redirect()->route('unitime.dashboard')->with('error', 'Synchronization exception: ' . $e->getMessage());
        }
    }

    /**
     * Upload a timetable XML manually to stage as a draft version
     */
    public function importTimetable(Request $request)
    {
        try {
            $file = $request->file('timetable_xml');

            if (!$file) {
                return back()->with('error', 'No XML file uploaded.');
            }

            $xmlContent = file_get_contents($file->getRealPath());
            $xml = @simplexml_load_string($xmlContent);

            if (!$xml) {
                return back()->with('error', 'Invalid or malformed XML file layout.');
            }

            $importedCount = 0;
            $errors = [];

            DB::transaction(function () use ($xml, $xmlContent, &$importedCount, &$errors) {
                $versionName = 'Manual Upload ' . now()->format('Y-m-d H:i');
                $version = TimetableVersion::create([
                    'version_name' => $versionName,
                    'status' => 'draft',
                    'description' => 'Manually uploaded timetable XML file',
                    'source' => 'manual',
                    'xml_content' => $xmlContent,
                ]);

                $classesElements = [];
                if ($xml->getName() === 'classes') {
                    $classesElements = $xml->class;
                } elseif ($xml->getName() === 'timetable') {
                    $classesElements = $xml->class;
                } elseif (isset($xml->class)) {
                    $classesElements = $xml->class;
                }

                foreach ($classesElements as $class) {
                    $classCode = (string)($class['id'] ?? $class['externalId']);
                    $schoolClass = SchoolClass::where('class_code', $classCode)->first();
                    $subject = $schoolClass ? ($schoolClass->subject ?? $schoolClass->class_name) : 'Unknown';

                    // 1. Mock structure (<class-meeting>)
                    if (isset($class->{'class-meeting'}) && count($class->{'class-meeting'}) > 0) {
                        foreach ($class->{'class-meeting'} as $meeting) {
                            $dayIdx = (int)$meeting['day'];
                            $dayNames = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
                            $day = $dayNames[$dayIdx] ?? 'Monday';

                            $startTime = (string)$meeting['startTime'];
                            $endTime = (string)$meeting['endTime'];

                            $formattedStart = substr($startTime, 0, 2) . ':' . substr($startTime, 2, 2);
                            $formattedEnd = substr($endTime, 0, 2) . ':' . substr($endTime, 2, 2);

                            $period = $this->getPeriodNumber($formattedStart);

                            TimetableVersionEntry::create([
                                'version_id' => $version->id,
                                'class_code' => $classCode,
                                'teacher_staff_id' => $schoolClass ? optional($schoolClass->teacher)->staff_id : 'Unknown',
                                'room_number' => $schoolClass ? optional($schoolClass->room)->room_number : 'Unknown',
                                'subject' => $subject,
                                'day' => $day,
                                'period' => $period,
                                'start_time' => $formattedStart,
                                'end_time' => $formattedEnd,
                            ]);
                            $importedCount++;
                        }
                    }
                    // 2. Production structure (<assignedTime>)
                    elseif (isset($class->assignedTime)) {
                        $meeting = $class->assignedTime;
                        $dayVal = (string)$meeting['day'];

                        if (is_numeric($dayVal)) {
                            $dayNames = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
                            $day = $dayNames[(int)$dayVal] ?? 'Monday';
                        } else {
                            $dayMap = [
                                'MON' => 'Monday', 'TUE' => 'Tuesday', 'WED' => 'Wednesday',
                                'THU' => 'Thursday', 'FRI' => 'Friday',
                                'MONDAY' => 'Monday', 'TUESDAY' => 'Tuesday', 'WEDNESDAY' => 'Wednesday',
                                'THURSDAY' => 'Thursday', 'FRIDAY' => 'Friday'
                            ];
                            $day = $dayMap[strtoupper($dayVal)] ?? $dayVal;
                        }

                        $startTime = (string)$meeting['start'];
                        if (strpos($startTime, ':') === false && strlen($startTime) === 4) {
                            $startTime = substr($startTime, 0, 2) . ':' . substr($startTime, 2, 2);
                        }

                        $endTime = (string)($meeting['end'] ?? '');
                        if (empty($endTime)) {
                            $startMinutes = (int)substr($startTime, 0, 2) * 60 + (int)substr($startTime, 3, 2);
                            $endMinutes = $startMinutes + 40;
                            $endTime = sprintf('%02d:%02d', floor($endMinutes / 60), $endMinutes % 60);
                        } elseif (strpos($endTime, ':') === false && strlen($endTime) === 4) {
                            $endTime = substr($endTime, 0, 2) . ':' . substr($endTime, 2, 2);
                        }

                        $period = $this->getPeriodNumber($startTime);

                        TimetableVersionEntry::create([
                            'version_id' => $version->id,
                            'class_code' => $classCode,
                            'teacher_staff_id' => $schoolClass ? optional($schoolClass->teacher)->staff_id : 'Unknown',
                            'room_number' => $schoolClass ? optional($schoolClass->room)->room_number : 'Unknown',
                            'subject' => $subject,
                            'day' => $day,
                            'period' => $period,
                            'start_time' => $startTime,
                            'end_time' => $endTime,
                        ]);
                        $importedCount++;
                    }
                }
            });

            return redirect()->route('unitime.dashboard')->with('success', "Timetable XML successfully staged as a new Draft version with {$importedCount} class meeting records.");
        } catch (\Exception $e) {
            Log::error('Timetable XML manual upload error: ' . $e->getMessage());
            return back()->with('error', 'Import failed: ' . $e->getMessage());
        }
    }

    /**
     * Preview timetable draft version
     */
    public function previewVersion($id)
    {
        $version = TimetableVersion::with('entries')->findOrFail($id);
        return view('unitime.preview', compact('version'));
    }

    /**
     * Publish a timetable draft version to the live system
     */
    public function publishVersion($id)
    {
        $version = TimetableVersion::with('entries')->findOrFail($id);

        try {
            DB::transaction(function () use ($version) {
                // 1. Archive current active timetables & versions
                TimetableVersion::where('status', 'published')->update(['status' => 'archived']);
                $version->update(['status' => 'published']);

                // 2. Clear active timetables
                Timetable::query()->delete();

                // 3. Reset School Classes assignments
                SchoolClass::query()->update([
                    'assigned_day' => null,
                    'assigned_time' => null,
                ]);

                // 4. Import entries into the active timetable matrix
                foreach ($version->entries as $entry) {
                    $schoolClass = SchoolClass::where('class_code', $entry->class_code)->first();
                    $teacher = Teacher::where('staff_id', $entry->teacher_staff_id)->first();
                    $room = Room::where('room_number', $entry->room_number)->first();

                    if (!$schoolClass || !$teacher || !$room) {
                        Log::warning("Publish Version skip: missing local entity for class [{$entry->class_code}], teacher [{$entry->teacher_staff_id}], room [{$entry->room_number}].");
                        continue;
                    }

                    // Create timetable entry
                    Timetable::create([
                        'class_id' => $schoolClass->id,
                        'teacher_id' => $teacher->id,
                        'room_id' => $room->id,
                        'subject' => $entry->subject,
                        'day' => $entry->day,
                        'period' => $entry->period,
                        'start_time' => $entry->start_time,
                        'end_time' => $entry->end_time,
                        'status' => 'active',
                        'generated_by' => 'unitime',
                    ]);

                    // Update school class with schedule information
                    $schoolClass->update([
                        'assigned_day' => $entry->day,
                        'assigned_time' => $entry->start_time,
                    ]);
                }
            });

            SystemNotification::create([
                'type' => 'timetable_published',
                'title' => 'Timetable version published',
                'message' => "Timetable version '{$version->version_name}' has been published and is now active for e-Relief.",
                'severity' => 'success',
                'action_url' => '/timetable',
            ]);

            return redirect()->route('unitime.dashboard')->with('success', "Timetable version '{$version->version_name}' has been successfully published!");

        } catch (\Exception $e) {
            Log::error('Publish Version Error: ' . $e->getMessage());
            return back()->with('error', 'Publish failed: ' . $e->getMessage());
        }
    }

    /**
     * Delete a timetable version draft
     */
    public function deleteVersion($id)
    {
        $version = TimetableVersion::findOrFail($id);

        if ($version->status === 'published') {
            return back()->with('error', 'Cannot delete the currently published and active timetable version.');
        }

        try {
            $version->delete(); // cascade deletes entries
            return redirect()->route('unitime.dashboard')->with('success', 'Timetable draft version deleted successfully.');
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to delete version: ' . $e->getMessage());
        }
    }

    /**
     * Export school data to UniTime (UPLOAD STEP)
     * POST: Teachers, Rooms, Classes → UniTime API
     */
    public function exportToUniTime()
    {
        try {
            $teachers = Teacher::where('is_exempt', false)->get();
            $rooms = Room::all();
            $classes = SchoolClass::with('teacher', 'room')->get();

            // Build XML using service
            $teachersXml = $this->xmlService->buildTeachersXml($teachers->toArray());
            $roomsXml = $this->xmlService->buildRoomsXml($rooms->toArray());
            $classesXml = $this->xmlService->buildClassesXml($classes->toArray());

            $results = [
                'teachers' => $this->unitimeService->uploadXmlToUniTime($teachersXml, 'staff'),
                'rooms' => $this->unitimeService->uploadXmlToUniTime($roomsXml, 'buildings'),
                'classes' => $this->unitimeService->uploadXmlToUniTime($classesXml, 'offerings'),
            ];

            UniTimeSyncHistory::create([
                'action' => 'export',
                'status' => collect($results)->every(fn($r) => $r) ? 'success' : 'partial',
                'details' => json_encode($results),
                'synced_count' => $teachers->count() + $rooms->count() + $classes->count(),
            ]);

            $successCount = collect($results)->filter(fn($r) => $r)->count();
            $message = $successCount === 3 
                ? "✅ All data exported to UniTime: {$teachers->count()} teachers, {$rooms->count()} rooms, {$classes->count()} classes"
                : "⚠️ Partial export: {$successCount}/3 data types sent successfully";

            SystemNotification::create([
                'type' => 'unitime_export',
                'title' => 'UniTime Export',
                'message' => $message,
                'severity' => $successCount === 3 ? 'success' : 'warning',
            ]);

            return back()->with($successCount === 3 ? 'success' : 'warning', $message);
        } catch (\Exception $e) {
            Log::error('UniTime Export Error: ' . $e->getMessage());
            UniTimeSyncHistory::create([
                'action' => 'export',
                'status' => 'failed',
                'details' => json_encode(['error' => $e->getMessage()]),
            ]);
            return back()->with('error', 'Export failed: ' . $e->getMessage());
        }
    }

    /**
     * Import generated timetable from UniTime (DOWNLOAD STEP)
     * GET: Fetch generated schedule → Parse XML → Store in timetables
     */
    public function importGeneratedTimetable()
    {
        try {
            // Fetch timetable XML from UniTime
            $xmlContent = $this->unitimeService->fetchTimetableFromUniTime(
                config('services.unitime.term', '2024-Spring')
            );

            if (!$xmlContent) {
                return back()->with('error', 'No timetable data received from UniTime.');
            }

            $xml = @simplexml_load_string($xmlContent);
            if (!$xml) {
                return back()->with('error', 'Invalid XML response from UniTime.');
            }

            $importedCount = 0;
            $conflictCount = 0;
            $errors = [];

            DB::transaction(function () use ($xml, $xmlContent, &$importedCount, &$conflictCount, &$errors) {
                // Create version record
                $version = TimetableVersion::create([
                    'version_name' => 'UniTime Import ' . now()->format('Y-m-d H:i'),
                    'status' => 'draft',
                    'description' => 'Auto-imported from UniTime',
                    'source' => 'unitime',
                    'xml_content' => $xmlContent,
                ]);

                // Parse classes from UniTime XML
                $classesElements = $xml->class ?? [];

                foreach ($classesElements as $class) {
                    $classCode = (string)($class['externalId'] ?? $class['id'] ?? '');
                    if (!$classCode) continue;

                    $schoolClass = SchoolClass::where('class_code', $classCode)
                        ->orWhere('name', $classCode)
                        ->first();

                    if (!$schoolClass) {
                        $errors[] = "Class {$classCode} not found in system";
                        continue;
                    }

                    // Parse time slots
                    $meetings = $class->{'class-meeting'} ?? $class->assignedTime ?? [];
                    if (!is_array($meetings) && $meetings) {
                        $meetings = [$meetings];
                    }

                    foreach ($meetings as $meeting) {
                        $dayIdx = (int)($meeting['day'] ?? 0);
                        $dayNames = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
                        $day = $dayNames[$dayIdx] ?? 'Monday';

                        $startTime = (string)($meeting['startTime'] ?? $meeting['start'] ?? '08:00');
                        $endTime = (string)($meeting['endTime'] ?? $meeting['end'] ?? '09:00');

                        // Normalize time format
                        if (strlen($startTime) === 4 && strpos($startTime, ':') === false) {
                            $startTime = substr($startTime, 0, 2) . ':' . substr($startTime, 2, 2);
                        }
                        if (strlen($endTime) === 4 && strpos($endTime, ':') === false) {
                            $endTime = substr($endTime, 0, 2) . ':' . substr($endTime, 2, 2);
                        }

                        $period = $this->getPeriodNumber($startTime);
                        $instructorId = (string)($meeting['instructor'] ?? $class['instructor'] ?? '');
                        $roomId = (string)($meeting['room'] ?? $class['room'] ?? '');

                        $teacher = Teacher::where('staff_id', $instructorId)
                            ->orWhere('id', $instructorId)
                            ->first();

                        $room = Room::where('room_number', $roomId)
                            ->orWhere('id', $roomId)
                            ->first();

                        if (!$teacher || !$room) {
                            $errors[] = "Missing teacher or room for class {$classCode}";
                            continue;
                        }

                        // Check for conflicts in this version
                        $conflict = TimetableVersionEntry::where('version_id', $version->id)
                            ->where('teacher_staff_id', $teacher->staff_id)
                            ->where('day', $day)
                            ->where('period', $period)
                            ->exists();

                        if ($conflict) {
                            $conflictCount++;
                            $errors[] = "Conflict: {$teacher->name} double-booked on {$day} period {$period}";
                            continue;
                        }

                        TimetableVersionEntry::create([
                            'version_id' => $version->id,
                            'class_code' => $schoolClass->class_code,
                            'teacher_staff_id' => $teacher->staff_id,
                            'room_number' => $room->room_number,
                            'subject' => $schoolClass->subject ?? 'Unknown',
                            'day' => $day,
                            'period' => $period,
                            'start_time' => $startTime,
                            'end_time' => $endTime,
                        ]);

                        $importedCount++;
                    }
                }
            });

            UniTimeSyncHistory::create([
                'action' => 'import',
                'status' => $conflictCount === 0 ? 'success' : 'warning',
                'details' => json_encode([
                    'imported' => $importedCount,
                    'conflicts' => $conflictCount,
                    'errors' => $errors,
                ]),
                'synced_count' => $importedCount,
            ]);

            $message = "✅ Imported {$importedCount} timetable entries";
            if ($conflictCount > 0) {
                $message .= " (⚠️ {$conflictCount} conflicts detected)";
            }

            SystemNotification::create([
                'type' => 'unitime_import',
                'title' => 'UniTime Timetable Imported',
                'message' => $message,
                'severity' => $conflictCount === 0 ? 'success' : 'warning',
            ]);

            return back()->with($conflictCount === 0 ? 'success' : 'warning', $message);
        } catch (\Exception $e) {
            Log::error('UniTime Import Error: ' . $e->getMessage());
            UniTimeSyncHistory::create([
                'action' => 'import',
                'status' => 'failed',
                'details' => json_encode(['error' => $e->getMessage()]),
            ]);
            return back()->with('error', 'Import failed: ' . $e->getMessage());
        }
    }

    /**
     * Get period number from start time
     */
    private function getPeriodNumber(string $startTime): int
    {
        $periods = [
            '07:30' => 1,
            '08:10' => 2,
            '08:50' => 3,
            '09:30' => 4,
            '10:30' => 5,
            '11:10' => 6,
            '11:50' => 7,
            '12:30' => 8,
        ];

        return $periods[$startTime] ?? 1;
    }

    /**
     * Find scheduling conflicts
     */
    private function findConflicts(): array
    {
        $conflicts = [];
        $timetables = Timetable::with(['teacher', 'schoolClass'])->get();

        foreach ($timetables as $t1) {
            foreach ($timetables as $t2) {
                if ($t1->id !== $t2->id 
                    && $t1->teacher_id === $t2->teacher_id
                    && $t1->day === $t2->day
                    && $t1->period === $t2->period) {
                    $conflicts[] = "Teacher {$t1->teacher->name} assigned to both {$t1->schoolClass->class_name} and {$t2->schoolClass->class_name} on {$t1->day} Period {$t1->period}";
                }
            }
        }

        return array_unique($conflicts);
    }

    /**
     * Find classes without teacher assignment
     */
    private function findUnassignedClasses(): array
    {
        return SchoolClass::whereNull('teacher_id')
            ->orWhereNull('room_id')
            ->get()
            ->map(fn($class) => "Class {$class->class_name} missing " . (!$class->teacher_id ? 'teacher' : 'room'))
            ->toArray();
    }
}
