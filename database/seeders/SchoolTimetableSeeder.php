<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Room;
use App\Models\Teacher;
use App\Models\SchoolClass;

class SchoolTimetableSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Create Primary School Classrooms
        $room1 = Room::create(['room_number' => 'Class 4A', 'capacity' => 35]);
        $room2 = Room::create(['room_number' => 'Class 4B', 'capacity' => 35]);
        $room3 = Room::create(['room_number' => 'Science Lab 1', 'capacity' => 40]);

        // 2. Create Teachers
        $teacher1 = Teacher::create(['staff_id' => 'T001', 'name' => 'Cikgu Ahmad', 'email' => 'ahmad@school.edu.my']);
        $teacher2 = Teacher::create(['staff_id' => 'T002', 'name' => 'Teacher Tan', 'email' => 'tan@school.edu.my']);

        // 3. Create Weekly Subjects/Classes
        SchoolClass::create([
            'class_name' => 'Standard 4 Mathematics',
            'teacher_id' => $teacher1->id,
            'room_id' => $room1->id,
            'number_of_slots' => 6
        ]);

        SchoolClass::create([
            'class_name' => 'Standard 4 Science',
            'teacher_id' => $teacher2->id,
            'room_id' => $room3->id,
            'number_of_slots' => 4   
        ]);
    }
}
