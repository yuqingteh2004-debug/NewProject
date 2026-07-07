<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Teacher;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Seed user accounts for all teachers and test students
     * 
     * FOR RIVERVALE SCHOOL DEPLOYMENT:
     * When the school deploys this system, they should:
     * 1. Add their teachers to the 'teachers' table via database or admin panel
     * 2. Re-run 'php artisan db:seed --class=UserSeeder' to auto-create user accounts for all teachers
     * 3. Each teacher will get a user account with:
     *    - Email: (taken from teacher record)
     *    - Password: password123 (default - should be changed by teacher on first login)
     *    - Role: teacher
     */
    public function run(): void
    {
        // 1. Create Admin User
        User::firstOrCreate(
            ['email' => 'admin@rivervale.edu.my'],
            [
                'name' => 'School Administrator',
                'password' => Hash::make('admin123'),
                'role' => 'admin',
                'teacher_id' => null,
            ]
        );

        // 2. Create Teacher Users from database
        $teachers = Teacher::all();
        foreach ($teachers as $teacher) {
            User::firstOrCreate(
                ['email' => $teacher->email],
                [
                    'name' => $teacher->name,
                    'password' => Hash::make('password123'),
                    'role' => 'teacher',
                    'teacher_id' => $teacher->id,
                ]
            );
        }

        // 3. Create Test Student Users
        User::firstOrCreate(
            ['email' => 'student1@school.edu.my'],
            [
                'name' => 'Student One',
                'password' => Hash::make('student123'),
                'role' => 'student',
                'teacher_id' => null,
                'cohort_name' => '4A-SCI',
            ]
        );

        User::firstOrCreate(
            ['email' => 'student2@school.edu.my'],
            [
                'name' => 'Student Two',
                'password' => Hash::make('student123'),
                'role' => 'student',
                'teacher_id' => null,
                'cohort_name' => '4B-SCI',
            ]
        );

        echo "✅ User accounts created successfully!\n";
        echo "   - 1 Admin\n";
        echo "   - " . $teachers->count() . " Teachers\n";
        echo "   - 2 Test Students\n";
        echo "\n";
        echo "🔑 TEST CREDENTIALS:\n";
        echo "   Admin:        admin@rivervale.edu.my / admin123\n";
        echo "   Teacher 1:    ahmad@school.edu.my / password123\n";
        echo "   Teacher 2:    tan@school.edu.my / password123\n";
        echo "   Student 1:    student1@school.edu.my / student123\n";
        echo "   Student 2:    student2@school.edu.my / student123\n";
    }
}
