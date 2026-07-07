<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Room;
use App\Models\Teacher;
use App\Models\SchoolClass;
use App\Models\Timetable;

class SchoolTimetableSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Create Primary School Classrooms
        $room1 = Room::create(['room_number' => 'Class 4A', 'capacity' => 35]);
        $room2 = Room::create(['room_number' => 'Class 4B', 'capacity' => 35]);
        $room3 = Room::create(['room_number' => 'Science Lab 1', 'capacity' => 40]);

        // 2. Create Teachers
        $teacher1 = Teacher::create([
            'staff_id' => 'T001',
            'name' => 'Cikgu Ahmad',
            'email' => 'ahmad@school.edu.my',
            'subject' => 'Science',
            'role' => 'teacher'
        ]);
        $teacher2 = Teacher::create([
            'staff_id' => 'T002',
            'name' => 'Teacher Tan',
            'email' => 'tan@school.edu.my',
            'subject' => 'Science',
            'role' => 'teacher'
        ]);

        // 3. Create Weekly Subjects/Classes
        $scienceClass = SchoolClass::create([
            'class_code' => '4A-SCI',
            'class_name' => 'Standard 4A',
            'level' => '4',
            'teacher_id' => $teacher1->id,
            'room_id' => $room1->id,
            'student_count' => 35,
            'subject' => 'Science',
            'assigned_day' => 'Monday',
            'assigned_time' => '10:30',
        ]);

        $secondScienceClass = SchoolClass::create([
            'class_code' => '4B-SCI',
            'class_name' => 'Standard 4B',
            'level' => '4',
            'teacher_id' => $teacher2->id,
            'room_id' => $room3->id,
            'student_count' => 35,
            'subject' => 'Science',
            'assigned_day' => 'Tuesday',
            'assigned_time' => '10:30',
        ]);

        Timetable::firstOrCreate(
            [
                'class_id' => $scienceClass->id,
                'teacher_id' => $teacher1->id,
                'day' => 'Monday',
                'period' => 5,
            ],
            [
                'room_id' => $room1->id,
                'subject' => 'Science',
                'start_time' => '10:30',
                'end_time' => '11:10',
                'status' => 'active',
                'generated_by' => 'seed',
            ]
        );

        Timetable::firstOrCreate(
            [
                'class_id' => $secondScienceClass->id,
                'teacher_id' => $teacher2->id,
                'day' => 'Tuesday',
                'period' => 5,
            ],
            [
                'room_id' => $room3->id,
                'subject' => 'Science',
                'start_time' => '10:30',
                'end_time' => '11:10',
                'status' => 'active',
                'generated_by' => 'seed',
            ]
        );
    }
}
