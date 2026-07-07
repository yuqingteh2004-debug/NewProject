<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $ahmad = DB::table('teachers')->where('email', 'ahmad@school.edu.my')->first();
        $tan = DB::table('teachers')->where('email', 'tan@school.edu.my')->first();

        if (!$ahmad || !$tan) {
            return;
        }

        DB::table('teachers')->where('id', $ahmad->id)->update(['subject' => 'Science']);
        DB::table('teachers')->where('id', $tan->id)->update(['subject' => 'Science']);

        $roomA = DB::table('rooms')->where('room_number', 'Class 4A')->first() ?: DB::table('rooms')->first();
        $roomB = DB::table('rooms')->where('room_number', 'Science Lab 1')->first() ?: $roomA;

        $ahmadClass = DB::table('school_classes')->where('teacher_id', $ahmad->id)->first();
        $tanClass = DB::table('school_classes')->where('teacher_id', $tan->id)->first();

        if (!$ahmadClass || !$tanClass || !$roomA || !$roomB) {
            return;
        }

        DB::table('school_classes')->where('id', $tanClass->id)->update([
            'class_code' => '4B-SCI',
            'class_name' => 'Standard 4B',
            'level' => '4',
            'room_id' => $roomB->id,
            'subject' => 'Science',
            'assigned_day' => 'Tuesday',
            'assigned_time' => '10:30',
        ]);

        DB::table('school_classes')->where('id', $ahmadClass->id)->update([
            'class_code' => '4A-SCI',
            'class_name' => 'Standard 4A',
            'level' => '4',
            'room_id' => $roomA->id,
            'subject' => 'Science',
            'assigned_day' => 'Monday',
            'assigned_time' => '10:30',
        ]);

        DB::table('timetables')->updateOrInsert(
            [
                'class_id' => $ahmadClass->id,
                'teacher_id' => $ahmad->id,
                'day' => 'Monday',
                'period' => 5,
            ],
            [
                'room_id' => $roomA->id,
                'subject' => 'Science',
                'start_time' => '10:30',
                'end_time' => '11:10',
                'status' => 'active',
                'generated_by' => 'demo',
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        DB::table('timetables')->updateOrInsert(
            [
                'class_id' => $tanClass->id,
                'teacher_id' => $tan->id,
                'day' => 'Tuesday',
                'period' => 5,
            ],
            [
                'room_id' => $roomB->id,
                'subject' => 'Science',
                'start_time' => '10:30',
                'end_time' => '11:10',
                'status' => 'active',
                'generated_by' => 'demo',
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        DB::table('users')->where('email', 'student1@school.edu.my')->update(['cohort_name' => '4A-SCI']);
        DB::table('users')->where('email', 'student2@school.edu.my')->update(['cohort_name' => '4B-SCI']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('timetables')->where('generated_by', 'demo')->delete();
    }
};
