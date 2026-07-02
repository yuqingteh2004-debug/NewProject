<?php

namespace Database\Seeders;

use App\Models\Teacher;
use App\Models\Room;
use App\Models\SchoolClass;
use Illuminate\Database\Seeder;

class RivervaleSchoolSeeder extends Seeder
{
    /**
     * Run the database seeds for Rivervale Primary School
     */
    public function run(): void
    {
        // STEP 1: Create Rooms (24 classes + special rooms)
        $this->seedRooms();

        // STEP 2: Create Teachers (200 teachers)
        $this->seedTeachers();

        // STEP 3: Create Classes (24 classes)
        $this->seedClasses();

        echo "✅ Rivervale School data seeded successfully!\n";
        echo "   - " . Room::count() . " rooms\n";
        echo "   - " . Teacher::count() . " teachers\n";
        echo "   - " . SchoolClass::count() . " classes\n";
    }

    /**
     * Seed all school rooms/classrooms
     */
    private function seedRooms(): void
    {
        $rooms = [
            // Level 4 Classrooms
            ['room_number' => '4-01', 'building' => '1', 'level' => '4', 'capacity' => 35, 'type' => 'classroom'],
            ['room_number' => '4-02', 'building' => '1', 'level' => '4', 'capacity' => 35, 'type' => 'classroom'],
            ['room_number' => '4-03', 'building' => '1', 'level' => '4', 'capacity' => 35, 'type' => 'classroom'],
            ['room_number' => '4-04', 'building' => '1', 'level' => '4', 'capacity' => 35, 'type' => 'classroom'],
            ['room_number' => '4-05', 'building' => '1', 'level' => '4', 'capacity' => 35, 'type' => 'classroom'],
            ['room_number' => '4-06', 'building' => '1', 'level' => '4', 'capacity' => 35, 'type' => 'classroom'],
            ['room_number' => '4-07', 'building' => '1', 'level' => '4', 'capacity' => 35, 'type' => 'classroom'],
            ['room_number' => '4-08', 'building' => '1', 'level' => '4', 'capacity' => 35, 'type' => 'classroom'],
            
            // Level 5 Classrooms
            ['room_number' => '5-01', 'building' => '2', 'level' => '5', 'capacity' => 35, 'type' => 'classroom'],
            ['room_number' => '5-02', 'building' => '2', 'level' => '5', 'capacity' => 35, 'type' => 'classroom'],
            ['room_number' => '5-03', 'building' => '2', 'level' => '5', 'capacity' => 35, 'type' => 'classroom'],
            ['room_number' => '5-04', 'building' => '2', 'level' => '5', 'capacity' => 35, 'type' => 'classroom'],
            ['room_number' => '5-05', 'building' => '2', 'level' => '5', 'capacity' => 35, 'type' => 'classroom'],
            ['room_number' => '5-06', 'building' => '2', 'level' => '5', 'capacity' => 35, 'type' => 'classroom'],
            ['room_number' => '5-07', 'building' => '2', 'level' => '5', 'capacity' => 35, 'type' => 'classroom'],
            ['room_number' => '5-08', 'building' => '2', 'level' => '5', 'capacity' => 35, 'type' => 'classroom'],
            
            // Level 6 Classrooms
            ['room_number' => '6-01', 'building' => '3', 'level' => '6', 'capacity' => 35, 'type' => 'classroom'],
            ['room_number' => '6-02', 'building' => '3', 'level' => '6', 'capacity' => 35, 'type' => 'classroom'],
            ['room_number' => '6-03', 'building' => '3', 'level' => '6', 'capacity' => 35, 'type' => 'classroom'],
            ['room_number' => '6-04', 'building' => '3', 'level' => '6', 'capacity' => 35, 'type' => 'classroom'],
            ['room_number' => '6-05', 'building' => '3', 'level' => '6', 'capacity' => 35, 'type' => 'classroom'],
            ['room_number' => '6-06', 'building' => '3', 'level' => '6', 'capacity' => 35, 'type' => 'classroom'],
            ['room_number' => '6-07', 'building' => '3', 'level' => '6', 'capacity' => 35, 'type' => 'classroom'],
            ['room_number' => '6-08', 'building' => '3', 'level' => '6', 'capacity' => 35, 'type' => 'classroom'],
            
            // Special rooms
            ['room_number' => 'Lab-01', 'building' => '4', 'level' => 'Special', 'capacity' => 30, 'type' => 'lab'],
            ['room_number' => 'Gym-01', 'building' => '4', 'level' => 'Special', 'capacity' => 60, 'type' => 'gymnasium'],
            ['room_number' => 'Music-01', 'building' => '4', 'level' => 'Special', 'capacity' => 25, 'type' => 'music_room'],
        ];

        foreach ($rooms as $room) {
            Room::firstOrCreate(['room_number' => $room['room_number']], $room);
        }
    }

    /**
     * Seed 200 teachers with departments and subjects
     */
    private function seedTeachers(): void
    {
        $subjects = ['Mathematics', 'English', 'Malay', 'Science', 'History', 'Geography', 'PE', 'Art', 'Music'];
        $departments = ['Mathematics', 'English', 'Malay', 'Science', 'Social Studies', 'Physical'];
        $roles = ['teacher', 'hod', 'kp'];

        // Generate 200 teachers
        for ($i = 1; $i <= 200; $i++) {
            $department = $departments[($i - 1) % count($departments)];
            $subject = $subjects[($i - 1) % count($subjects)];
            $role = $i <= 10 ? 'hod' : ($i <= 20 ? 'kp' : 'teacher');
            $isHod = ($role === 'hod');

            Teacher::firstOrCreate(
                ['staff_id' => 'T' . str_pad($i, 4, '0', STR_PAD_LEFT)],
                [
                    'name' => $this->generateTeacherName($i),
                    'email' => 'teacher' . $i . '@rivervale.edu.my',
                    'phone' => '01' . rand(10000000, 99999999),
                    'subject' => $subject,
                    'department' => $department,
                    'role' => $role,
                    'is_hod' => $isHod,
                    'is_exempt' => $isHod || ($role === 'kp'),
                    'max_relief_per_week' => $isHod ? 0 : 5,
                ]
            );
        }
    }

    /**
     * Seed 24 school classes
     */
    private function seedClasses(): void
    {
        $levels = [
            ['level' => '4', 'rooms' => 8, 'subjects' => ['Mathematics', 'English', 'Malay', 'Science', 'History', 'Geography', 'PE', 'Art']],
            ['level' => '5', 'rooms' => 8, 'subjects' => ['Mathematics', 'English', 'Malay', 'Science', 'History', 'Geography', 'PE', 'Music']],
            ['level' => '6', 'rooms' => 8, 'subjects' => ['Mathematics', 'English', 'Malay', 'Science', 'History', 'Geography', 'PE', 'Art']],
        ];

        foreach ($levels as $levelData) {
            $level = $levelData['level'];
            
            for ($i = 1; $i <= $levelData['rooms']; $i++) {
                $classCode = $level . chr(64 + $i); // 4A, 4B, etc
                $roomNumber = $level . '-' . str_pad($i, 2, '0', STR_PAD_LEFT);
                $subject = $levelData['subjects'][$i - 1];

                // Get corresponding teacher and room
                $teacher = Teacher::whereSubject($subject)->whereRole('teacher')->inRandomOrder()->first();
                $room = Room::where('room_number', $roomNumber)->first();

                if ($teacher && $room) {
                    SchoolClass::firstOrCreate(
                        ['class_code' => $classCode],
                        [
                            'class_name' => "Standard {$classCode}",
                            'level' => $level,
                            'teacher_id' => $teacher->id,
                            'room_id' => $room->id,
                            'student_count' => 35,
                            'subject' => $subject,
                        ]
                    );
                }
            }
        }
    }

    /**
     * Generate realistic teacher names
     */
    private function generateTeacherName(int $id): string
    {
        $prefixes = ['Pn.', 'En.', 'Cikgu', 'Mr.', 'Mrs.', 'Ms.'];
        $maleNames = ['Ahmad', 'Mohamed', 'Hassan', 'Ali', 'Rajan', 'Lim', 'David', 'Azmi', 'Rizal'];
        $femaleNames = ['Siti', 'Nur', 'Aida', 'Norzila', 'Kavitha', 'Lee', 'Rashidah', 'Faridah'];
        $surnames = ['Rahman', 'Abdullah', 'Hassan', 'Lim', 'Tan', 'Lee', 'Rajan', 'Kumar'];

        $prefix = $prefixes[$id % count($prefixes)];
        $firstName = ($id % 2 === 0) 
            ? $maleNames[($id / 2) % count($maleNames)]
            : $femaleNames[($id / 2) % count($femaleNames)];
        $surname = $surnames[$id % count($surnames)];

        return "{$prefix} {$firstName} {$surname}";
    }
}
