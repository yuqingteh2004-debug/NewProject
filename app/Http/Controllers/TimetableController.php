<?php

namespace App\Http\Controllers;

use App\Models\SchoolClass;
use App\Models\Timetable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class TimetableController extends Controller
{
    /**
     * Display role-specific timetable views from Laravel database.
     * Generated schedules are imported from UniTime via REST API.
     */
    public function index()
    {
        $user = Auth::user();

        if ($user->isAdmin() || $user->isKP()) {
            return $this->adminView();
        }

        if ($user->isTeacher()) {
            return $this->teacherView($user);
        }

        if ($user->isStudent()) {
            return $this->studentView($user);
        }

        abort(403, 'Unauthorized');
    }

    /**
     * Admin/KP: all class schedules and UniTime sync status
     */
    private function adminView()
    {
        $classes = SchoolClass::with(['teacher', 'room'])->get();

        return view('timetable.admin', compact('classes'));
    }

    /**
     * Teacher: periods assigned to this lecturer
     */
    private function teacherView($user)
    {
        if (!$user->teacher_id) {
            abort(403, 'Teacher account not linked to a teacher record');
        }

        $entries = Timetable::with(['schoolClass', 'room'])
            ->where('teacher_id', $user->teacher_id)
            ->where('status', 'active')
            ->orderByRaw("FIELD(day, 'Monday','Tuesday','Wednesday','Thursday','Friday')")
            ->orderBy('period')
            ->get();

        // Fallback to school_classes demo data if timetables table is empty
        if ($entries->isEmpty()) {
            $classes = SchoolClass::where('teacher_id', $user->teacher_id)
                ->whereNotNull('assigned_day')
                ->get();
            return view('timetable.teacher', compact('classes', 'entries'));
        }

        return view('timetable.teacher', ['entries' => $entries, 'classes' => collect()]);
    }

    /**
     * Student: timetable for their class cohort only
     */
    private function studentView($user)
    {
        if (!$user->cohort_name) {
            abort(403, 'Student account is not linked to a class');
        }

        $classIds = SchoolClass::query()
            ->where('class_code', $user->cohort_name)
            ->orWhere('class_name', $user->cohort_name)
            ->pluck('id');

        $entries = Timetable::with(['schoolClass', 'teacher', 'room'])
            ->whereIn('class_id', $classIds)
            ->where('status', 'active')
            ->orderByRaw("FIELD(day, 'Monday','Tuesday','Wednesday','Thursday','Friday')")
            ->orderBy('period')
            ->get();

        if ($entries->isEmpty()) {
            $classes = SchoolClass::whereIn('id', $classIds)
                ->whereNotNull('assigned_day')
                ->get();
            return view('timetable.student', compact('classes', 'entries'));
        }

        return view('timetable.student', ['entries' => $entries, 'classes' => collect()]);
    }

    /**
     * POST school data to UniTime REST API for timetable generation
     */
    public function pushToLiveUniTime()
    {
        $serverUrl = env('UNITIME_SERVER_URL', 'http://localhost:8080/UniTime');
        $sessionId = env('UNITIME_SESSION_ID', '1');
        $username = env('UNITIME_USERNAME', 'admin');
        $password = env('UNITIME_PASSWORD', 'admin');

        $apiUrl = "{$serverUrl}/api/exchange?type=timetable&session={$sessionId}&role=Administrator";
        $classes = DB::table('school_classes')->get();

        $payload = [
            'academicSession' => $sessionId,
            'classes' => $classes->map(function ($class) {
                return [
                    'externalId' => $class->id,
                    'name' => $class->class_name,
                    'numberOfSlots' => $class->number_of_slots ?? 1,
                    'teacherId' => $class->teacher_id,
                    'roomId' => $class->room_id,
                ];
            })->toArray(),
        ];

        try {
            $response = Http::withBasicAuth($username, $password)
                ->contentType('application/json')
                ->timeout(30)
                ->post($apiUrl, $payload);

            if ($response->failed()) {
                return redirect('/timetable')->with('error', 'UniTime sync failed: ' . $response->body());
            }

            return redirect('/timetable')->with('success', 'Data sent to UniTime for timetable generation.');
        } catch (\Exception $e) {
            return redirect('/timetable')->with('error', 'Cannot reach UniTime server: ' . $e->getMessage());
        }
    }

    /**
     * GET generated timetable results from UniTime REST API and save to database
     */
    public function importFromUniTime()
    {
        $serverUrl = env('UNITIME_SERVER_URL', 'http://localhost:8080/UniTime');
        $sessionId = env('UNITIME_SESSION_ID', '1');
        $username = env('UNITIME_USERNAME', 'admin');
        $password = env('UNITIME_PASSWORD', 'admin');

        $apiUrl = "{$serverUrl}/api/exchange?type=timetable&session={$sessionId}&role=Administrator";

        try {
            $response = Http::withBasicAuth($username, $password)->timeout(30)->get($apiUrl);

            if ($response->failed()) {
                return redirect('/timetable')->with('error', 'UniTime import failed.');
            }

            $xml = simplexml_load_string($response->body());
            if ($xml === false) {
                return redirect('/timetable')->with('error', 'Invalid XML returned from UniTime.');
            }

            foreach ($xml->class as $xmlClass) {
                $externalId = (string) $xmlClass['externalId'];
                $assignedDay = (string) $xmlClass->assignedTime->day;
                $assignedTime = (string) $xmlClass->assignedTime->start;

                DB::table('school_classes')->where('id', $externalId)->update([
                    'assigned_day' => $assignedDay,
                    'assigned_time' => $assignedTime,
                ]);
            }

            return redirect('/timetable')->with('success', 'Timetable imported from UniTime successfully.');
        } catch (\Exception $e) {
            return redirect('/timetable')->with('error', 'Import error: ' . $e->getMessage());
        }
    }

    /**
     * Export school configuration as JSON for UniTime
     */
    public function exportToUniTime()
    {
        $classes = DB::table('school_classes')->get();
        $teachers = DB::table('teachers')->get();
        $rooms = DB::table('rooms')->get();

        return response()->json([
            'academicSession' => env('UNITIME_SESSION_ID', '1'),
            'teachers' => $teachers,
            'rooms' => $rooms,
            'classes' => $classes,
        ], 200, [], JSON_PRETTY_PRINT);
    }
}
