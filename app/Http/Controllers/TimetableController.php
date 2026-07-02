<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class TimetableController extends Controller
{
    /**
     * Display role-specific dashboard views using MySQL records
     */
    public function index()
    {
        $user = Auth::user();

        // 1. ADMIN LOGIC FLOW
        if ($user->role === 'admin') {
            $classes = DB::table('school_classes')->get();
            foreach ($classes as $class) {
                $class->teacher = DB::table('teachers')->where('id', $class->teacher_id)->first();
                $class->room = DB::table('rooms')->where('id', $class->room_id)->first();
            }
            return view('timetable.admin', compact('classes'));
        }

        // 2. TEACHER LOGIC FLOW (Filters rows matching their explicit user id key)
        if ($user->role === 'teacher') {
            $classes = DB::table('school_classes')
                ->where('teacher_id', $user->id)
                ->whereNotNull('assigned_day')
                ->get();
            return view('timetable.teacher', compact('classes'));
        }

        // 3. STUDENT LOGIC FLOW (Filters records matching their specific class tracking stream)
        if ($user->role === 'student') {
            $classes = DB::table('school_classes')
                ->where('class_name', $user->cohort_name)
                ->whereNotNull('assigned_day')
                ->get();
            return view('timetable.student', compact('classes'));
        }
    }

    /**
     * Push MySQL tables out to UniTime server API instance running via Docker
     */
    public function pushToLiveUniTime()
    {
        $serverUrl = env('UNITIME_SERVER_URL', 'http://localhost:8888/UniTime');
        $sessionId = env('UNITIME_SESSION_ID', '1');
        $username = env('UNITIME_USERNAME', 'admin');
        $password = env('UNITIME_PASSWORD', 'admin');

        $apiUrl = "{$serverUrl}/api/exchange?type=timetable&session={$sessionId}&role=Administrator";
        $classes = DB::table('school_classes')->get();

        $payload = [
            'academicSession' => $sessionId,
            'classes' => $classes->map(function($class) {
                return [
                    'externalId' => $class->id,
                    'name' => $class->class_name,
                    'numberOfSlots' => $class->number_of_slots,
                    'teacherId' => $class->teacher_id,
                    'roomId' => $class->room_id,
                ];
            })->toArray()
        ];

        try {
            $response = Http::withBasicAuth($username, $password)
                ->contentType('application/json')
                ->timeout(30)
                ->post($apiUrl, $payload);

            if ($response->failed()) {
                return redirect('/timetable')->with('error', 'Sync Failure: ' . $response->body());
            }

            return redirect('/timetable')->with('success', 'MySQL data structure pushed cleanly to UniTime execution layer!');

        } catch (\Exception $e) {
            return redirect('/timetable')->with('error', 'Network Connection Timeout: ' . $e->getMessage());
        }
    }

    /**
     * Import calculated schedule constraints back into school_classes MySQL table rows
     */
    public function importFromUniTime()
    {
        $serverUrl = env('UNITIME_SERVER_URL', 'http://localhost:8888/UniTime');
        $sessionId = env('UNITIME_SESSION_ID', '1');
        $username = env('UNITIME_USERNAME', 'admin');
        $password = env('UNITIME_PASSWORD', 'admin');

        $apiUrl = "{$serverUrl}/api/exchange?type=timetable&session={$sessionId}&role=Administrator";

        try {
            $response = Http::withBasicAuth($username, $password)->timeout(30)->get($apiUrl);

            if ($response->failed()) {
                return redirect('/timetable')->with('error', 'Import Engine Failed.');
            }

            $xml = simplexml_load_string($response->body());
            if ($xml === false) {
                return redirect('/timetable')->with('error', 'Malformed XML data layout returned from engine.');
            }

            foreach ($xml->class as $xmlClass) {
                $externalId = (string)$xmlClass['externalId'];
                $assignedDay = (string)$xmlClass->assignedTime->day;   
                $assignedTime = (string)$xmlClass->assignedTime->start; 

                // Updates the record inside your live MySQL database table
                DB::table('school_classes')->where('id', $externalId)->update([
                    'assigned_day' => $assignedDay,
                    'assigned_time' => $assignedTime
                ]);
            }

            return redirect('/timetable')->with('success', 'MySQL data tables successfully updated with finalized schedules!');

        } catch (\Exception $e) {
            return redirect('/timetable')->with('error', 'Import Process Exception Error: ' . $e->getMessage());
        }
    }
}
