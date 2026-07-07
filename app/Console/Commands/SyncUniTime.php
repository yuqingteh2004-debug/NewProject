<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\UniTimeService;
use App\Services\UniTimeXmlService;
use App\Models\Teacher;
use App\Models\Room;
use App\Models\SchoolClass;
use App\Models\TimetableVersion;
use App\Models\TimetableVersionEntry;
use App\Models\UniTimeSyncHistory;
use App\Models\SystemNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SyncUniTime extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'unitime:sync {--force : Force synchronization even if auto-sync is disabled}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Pushes teachers, rooms, and classes to UniTime and pulls the solved timetable';

    protected $unitimeService;
    protected $xmlService;

    public function __construct(UniTimeService $unitimeService, UniTimeXmlService $xmlService)
    {
        parent::__construct();
        $this->unitimeService = $unitimeService;
        $this->xmlService = $xmlService;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $force = $this->option('force');

        if (!$this->unitimeService->autoSync && !$force) {
            $this->info('UniTime Auto-Sync is disabled. Skipping sync. Use --force to run anyway.');
            return 0;
        }

        $this->info('Starting UniTime Synchronization...');

        // 1. Create a log entry as running
        $log = UniTimeSyncHistory::create([
            'sync_type' => 'full',
            'status' => 'running',
            'records_count' => 0,
            'initiated_by' => 'system',
        ]);

        try {
            // 2. Fetch Data
            $teachers = Teacher::all()->toArray();
            $rooms = Room::all()->toArray();
            $classes = SchoolClass::with(['teacher', 'room'])->get()->toArray();

            $term = $this->unitimeService->term;
            $year = $this->unitimeService->year;
            $campus = $this->unitimeService->campus;

            // 3. Build XML
            $teachersXml = $this->xmlService->buildTeachersXml($teachers, $term, $year, $campus);
            $roomsXml = $this->xmlService->buildRoomsXml($rooms, $term, $year, $campus);
            $classesXml = $this->xmlService->buildClassesXml($classes, $term, $year, $campus);

            // 4. Export XMLs programmatically via API
            $this->info('Exporting staff to UniTime...');
            $teachersSuccess = $this->unitimeService->exportXmlToUniTime($teachersXml, 'staff');

            $this->info('Exporting rooms to UniTime...');
            $roomsSuccess = $this->unitimeService->exportXmlToUniTime($roomsXml, 'buildings');

            $this->info('Exporting offerings to UniTime...');
            $classesSuccess = $this->unitimeService->exportXmlToUniTime($classesXml, 'offerings');

            if (!$teachersSuccess || !$roomsSuccess || !$classesSuccess) {
                $failed = [];
                if (!$teachersSuccess) $failed[] = 'staff';
                if (!$roomsSuccess) $failed[] = 'rooms';
                if (!$classesSuccess) $failed[] = 'offerings';
                
                throw new \Exception('Export failed for XML types: ' . implode(', ', $failed));
            }

            // 5. Fetch Solved Timetable XML programmatically
            $this->info('Pulling solved timetable from UniTime API...');
            $timetableXml = $this->unitimeService->importClassesXmlFromUniTime();

            if (!$timetableXml) {
                throw new \Exception('Failed to pull solved timetable XML from UniTime API.');
            }

            // 6. Parse and store timetable version in Database Transaction
            $importedCount = 0;
            $errors = [];

            DB::transaction(function () use ($timetableXml, &$importedCount, &$errors, $term, $year) {
                $xml = @simplexml_load_string($timetableXml);
                if (!$xml) {
                    throw new \Exception('Invalid or malformed XML returned from UniTime API.');
                }

                // Create a new timetable draft version
                $versionName = 'Auto-Sync ' . now()->format('Y-m-d H:i');
                $version = TimetableVersion::create([
                    'version_name' => $versionName,
                    'status' => 'draft',
                    'description' => "Automated background sync for {$term} ({$year})",
                    'source' => 'unitime',
                    'xml_content' => $timetableXml,
                ]);

                // Parse XML (Supporting both mock and production structures)
                // Case A: Mock structure (<classes><class id="..."><class-meeting day="..." startTime="..." endTime="..."/></class></classes>)
                // Case B: Production structure (<timetable><class externalId="..."><assignedTime day="..." start="..." end="..."/></class></timetable>)
                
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
                    
                    // Retrieve School Class from DB to verify it exists
                    $schoolClass = SchoolClass::where('class_code', $classCode)->first();
                    $subject = $schoolClass ? ($schoolClass->subject ?? $schoolClass->class_name) : 'Unknown';

                    // Parse meetings
                    // Mock Structure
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
                    // Production Structure
                    elseif (isset($class->assignedTime)) {
                        $meeting = $class->assignedTime;
                        $dayVal = (string)$meeting['day']; // index or string

                        if (is_numeric($dayVal)) {
                            $dayNames = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
                            $day = $dayNames[(int)$dayVal] ?? 'Monday';
                        } else {
                            // Map short day names
                            $dayMap = [
                                'MON' => 'Monday', 'TUE' => 'Tuesday', 'WED' => 'Wednesday',
                                'THU' => 'Thursday', 'FRI' => 'Friday',
                                'MONDAY' => 'Monday', 'TUESDAY' => 'Tuesday', 'WEDNESDAY' => 'Wednesday',
                                'THURSDAY' => 'Thursday', 'FRIDAY' => 'Friday'
                            ];
                            $day = $dayMap[strtoupper($dayVal)] ?? $dayVal;
                        }

                        $startTime = (string)$meeting['start']; // e.g. "0730" or "07:30"
                        if (strpos($startTime, ':') === false && strlen($startTime) === 4) {
                            $startTime = substr($startTime, 0, 2) . ':' . substr($startTime, 2, 2);
                        }

                        $endTime = (string)($meeting['end'] ?? '');
                        if (empty($endTime)) {
                            // default 40 minutes duration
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

            // 7. Update log status as success
            $log->update([
                'status' => 'success',
                'records_count' => $importedCount,
                'details' => ['message' => "Successfully synchronized and created timetable draft version."],
            ]);

            SystemNotification::create([
                'type' => 'unitime_sync_success',
                'title' => 'UniTime Sync Successful',
                'message' => "Auto-Sync complete. Staged {$importedCount} class meetings as draft timetable.",
                'severity' => 'success',
                'action_url' => '/unitime-integration/dashboard',
            ]);

            $this->info("Synchronization successful! Synced {$importedCount} records.");
            return 0;

        } catch (\Exception $e) {
            $this->error('Sync Error: ' . $e->getMessage());

            $log->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            SystemNotification::create([
                'type' => 'unitime_sync_failed',
                'title' => 'UniTime Sync Failed',
                'message' => 'The automated synchronization failed: ' . $e->getMessage(),
                'severity' => 'danger',
                'action_url' => '/unitime-integration/dashboard',
            ]);

            return 1;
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
}
