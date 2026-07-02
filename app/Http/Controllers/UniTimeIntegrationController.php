<?php

namespace App\Http\Controllers;

use App\Models\Teacher;
use App\Models\Room;
use App\Models\SchoolClass;
use App\Models\Timetable;
use App\Services\UniTimeXmlService;
use App\Services\UniTimeService;
use Illuminate\Http\Request;

class UniTimeIntegrationController extends Controller
{
    protected $xmlService;
    protected $unitimeService;

    public function __construct(UniTimeXmlService $xmlService, UniTimeService $unitimeService)
    {
        $this->xmlService = $xmlService;
        $this->unitimeService = $unitimeService;
    }

    /**
     * STEP 1: Upload Rivervale Data to UniTime
     */
    public function uploadToUniTime()
    {
        try {
            // Get all school data
            $teachers = Teacher::all()->toArray();
            $rooms = Room::all()->toArray();
            $classes = SchoolClass::with(['teacher', 'room'])->get()->toArray();

            // Generate XML
            $teachersXml = $this->xmlService->buildTeachersXml($teachers);
            $roomsXml = $this->xmlService->buildRoomsXml($rooms);
            $classesXml = $this->xmlService->buildClassesXml($classes);

            // Upload to UniTime
            $results = [
                'teachers' => $this->unitimeService->uploadXmlToUniTime($teachersXml, 'staff'),
                'rooms' => $this->unitimeService->uploadXmlToUniTime($roomsXml, 'buildings'),
                'classes' => $this->unitimeService->uploadXmlToUniTime($classesXml, 'offerings'),
            ];

            \Log::info('UniTime Upload Results', $results);

            return view('unitime.integration-step1', [
                'results' => $results,
                'teacherCount' => count($teachers),
                'roomCount' => count($rooms),
                'classCount' => count($classes),
            ]);

        } catch (\Exception $e) {
            \Log::error('UniTime Upload Error: ' . $e->getMessage());
            return back()->with('error', 'UniTime upload failed: ' . $e->getMessage());
        }
    }

    /**
     * STEP 2: Download Generated Timetable from UniTime
     * (Manual step - admin exports from UniTime)
     */
    public function downloadFromUniTime()
    {
        return view('unitime.integration-step2');
    }

    /**
     * STEP 3: Import Timetable into Laravel Database
     */
    public function importTimetable(Request $request)
    {
        try {
            $file = $request->file('timetable_xml');

            if (!$file) {
                return back()->with('error', 'No file uploaded');
            }

            $xml = simplexml_load_file($file->getRealPath());

            if (!$xml) {
                return back()->with('error', 'Invalid XML file');
            }

            $importedCount = 0;
            $errors = [];

            // Parse XML and import timetable entries
            foreach ($xml->class as $class) {
                try {
                    $classCode = (string)$class['id'];
                    $schoolClass = SchoolClass::where('class_code', $classCode)->first();

                    if (!$schoolClass) {
                        $errors[] = "Class {$classCode} not found";
                        continue;
                    }

                    // Import periods for this class
                    foreach ($class->{'class-meeting'} as $period) {
                        $dayIdx = (int)$period['day'];
                        $dayNames = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
                        $day = $dayNames[$dayIdx] ?? 'Unknown';

                        $startTime = (string)$period['startTime'];
                        $endTime = (string)$period['endTime'];

                        // Format times (convert from 0730 to 07:30)
                        $formattedStart = substr($startTime, 0, 2) . ':' . substr($startTime, 2, 2);
                        $formattedEnd = substr($endTime, 0, 2) . ':' . substr($endTime, 2, 2);

                        // Get teacher and room
                        $teacher = $schoolClass->teacher;
                        $room = $schoolClass->room;

                        if (!$teacher || !$room) {
                            $errors[] = "Teacher or room missing for class {$classCode}";
                            continue;
                        }

                        // Create timetable entry
                        Timetable::updateOrCreate(
                            [
                                'class_id' => $schoolClass->id,
                                'day' => $day,
                                'period' => $this->getPeriodNumber($formattedStart),
                            ],
                            [
                                'teacher_id' => $teacher->id,
                                'room_id' => $room->id,
                                'subject' => $schoolClass->subject ?? $teacher->subject,
                                'start_time' => $formattedStart,
                                'end_time' => $formattedEnd,
                                'status' => 'active',
                                'generated_by' => 'unitime',
                            ]
                        );

                        $importedCount++;
                    }

                } catch (\Exception $e) {
                    $errors[] = "Error processing class: " . $e->getMessage();
                }
            }

            return view('unitime.integration-step3-result', [
                'importedCount' => $importedCount,
                'errors' => $errors,
                'totalTimetables' => Timetable::count(),
            ])->with('success', "Successfully imported {$importedCount} timetable entries");

        } catch (\Exception $e) {
            \Log::error('Timetable Import Error: ' . $e->getMessage());
            return back()->with('error', 'Import failed: ' . $e->getMessage());
        }
    }

    /**
     * Get period number from start time
     */
    private function getPeriodNumber(string $startTime): int
    {
        $periods = config('rivervale.periods', [
            ['start' => '07:30'],
            ['start' => '08:10'],
            ['start' => '08:50'],
            ['start' => '09:30'],
            ['start' => '10:30'],
            ['start' => '11:10'],
            ['start' => '11:50'],
            ['start' => '12:30'],
        ]);

        foreach ($periods as $idx => $period) {
            if ($period['start'] === $startTime) {
                return $idx + 1;
            }
        }

        return 1; // Default
    }

    /**
     * STEP 4: Verify & Validate Imported Timetable
     */
    public function validateTimetable()
    {
        $validation = [
            'totalTimetables' => Timetable::count(),
            'totalClasses' => SchoolClass::count(),
            'totalTeachers' => Teacher::count(),
            'totalRooms' => Room::count(),
            'conflicts' => $this->findConflicts(),
            'unassignedClasses' => $this->findUnassignedClasses(),
        ];

        if (empty($validation['conflicts']) && empty($validation['unassignedClasses'])) {
            $message = 'success';
            $status = 'Timetable is valid and conflict-free!';
        } else {
            $message = 'warning';
            $status = 'Timetable has issues - see below';
        }

        return view('unitime.integration-step4-validate', compact('validation', 'message', 'status'));
    }

    /**
     * Find scheduling conflicts
     */
    private function findConflicts(): array
    {
        $conflicts = [];

        // Check for teacher conflicts (same teacher in 2 places at same time)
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

        return $conflicts;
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

    /**
     * Show integration dashboard
     */
    public function dashboard()
    {
        return view('unitime.integration-dashboard', [
            'step1Complete' => Teacher::count() > 0,
            'step2Complete' => false, // Manual step
            'step3Complete' => Timetable::count() > 0,
            'step4Complete' => empty($this->findConflicts()),
            'stats' => [
                'teachers' => Teacher::count(),
                'rooms' => Room::count(),
                'classes' => SchoolClass::count(),
                'timetables' => Timetable::count(),
            ],
        ]);
    }
}
