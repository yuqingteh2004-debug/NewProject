#!/usr/bin/env php
<?php
/**
 * SETUP SCRIPT - Create test data to properly test relief system
 * Run this: php artisan tinker
 * Then copy-paste everything below
 */

echo "\n🚀 SETTING UP TEST DATA FOR RELIEF SYSTEM\n";
echo "=========================================\n\n";

// 1. Create Mr. Ahmad if doesn't exist
echo "1️⃣  Creating Mr. Ahmad (teacher)...\n";
$ahmad = \App\Models\Teacher::firstOrCreate(
    ['name' => 'Mr. Ahmad'],
    [
        'staff_id' => 'STF001',
        'email' => 'ahmad@school.com',
        'phone' => '555-0001',
        'subject' => 'Mathematics',
        'is_exempt' => false
    ]
);
echo "   ✅ Ahmad created/found (ID: {$ahmad->id}, Subject: {$ahmad->subject})\n";

// 2. Create another Math teacher (for relief coverage)
echo "\n2️⃣  Creating relief candidates (same subject)...\n";
$reliefTeachers = [];
$reliefNames = ['Ms. Layla', 'Mr. Hassan', 'Ms. Fatima'];
foreach ($reliefNames as $name) {
    $teacher = \App\Models\Teacher::firstOrCreate(
        ['name' => $name],
        [
            'staff_id' => 'STF' . rand(100, 999),
            'email' => strtolower(str_replace(' ', '.', $name)) . '@school.com',
            'subject' => 'Mathematics',
            'is_exempt' => false
        ]
    );
    $reliefTeachers[] = $teacher;
    echo "   ✅ $name created/found\n";
}

// 3. Create test classes
echo "\n3️⃣  Creating test classes...\n";
$classes = [];
for ($i = 1; $i <= 3; $i++) {
    $class = \App\Models\SchoolClass::firstOrCreate(
        ['name' => '10A_' . $i],
        [
            'level' => 10,
            'section' => 'A' . $i,
            'capacity' => 30
        ]
    );
    $classes[] = $class;
    echo "   ✅ Class {$class->name} created\n";
}

// 4. Create timetable entries for Ahmad (Monday to Wednesday)
echo "\n4️⃣  Creating timetable for Ahmad...\n";
$days = ['monday', 'tuesday', 'wednesday'];
$periods = [1, 2, 3];

foreach ($days as $day) {
    foreach ($periods as $period) {
        $timetable = \App\Models\Timetable::firstOrCreate(
            [
                'teacher_id' => $ahmad->id,
                'day' => $day,
                'period' => $period
            ],
            [
                'class_id' => $classes[array_rand($classes)]->id,
                'subject' => 'Mathematics',
                'start_time' => '08:00',
                'end_time' => '09:00',
                'status' => 'active'
            ]
        );
        echo "   ✅ Timetable: $day, Period $period\n";
    }
}

// 5. Create timetable for relief teachers (staggered)
echo "\n5️⃣  Creating timetable for relief teachers...\n";
foreach ($reliefTeachers as $index => $teacher) {
    foreach ($days as $dayIdx => $day) {
        foreach ($periods as $periodIdx => $period) {
            // Offset so they're free when Ahmad teaches
            $offsetPeriod = ($period + $index + 1) % 3 + 1;
            if ($offsetPeriod == $period) $offsetPeriod = ($period % 3) + 1; // Change if conflicts

            $timetable = \App\Models\Timetable::firstOrCreate(
                [
                    'teacher_id' => $teacher->id,
                    'day' => $day,
                    'period' => $offsetPeriod
                ],
                [
                    'class_id' => $classes[array_rand($classes)]->id,
                    'subject' => 'Mathematics',
                    'start_time' => '09:00',
                    'end_time' => '10:00',
                    'status' => 'active'
                ]
            );
        }
    }
    echo "   ✅ Timetable created for {$teacher->name}\n";
}

// 6. Create a KP/Admin user
echo "\n6️⃣  Creating admin user for approval...\n";
$admin = \App\Models\User::firstOrCreate(
    ['email' => 'kp@school.com'],
    [
        'name' => 'Mr. Karim (KP)',
        'password' => \Illuminate\Support\Facades\Hash::make('password'),
        'role' => 'kp'
    ]
);
echo "   ✅ Admin created: {$admin->name} (email: {$admin->email})\n";

// 7. Create a leave request for Ahmad
echo "\n7️⃣  Creating leave request for Ahmad...\n";
$today = \Carbon\Carbon::today();
$leaveStart = $today->copy()->next('monday');
$leaveEnd = $leaveStart->copy()->addDays(2); // Mon, Tue, Wed

$leave = \App\Models\LeaveRequest::create([
    'teacher_id' => $ahmad->id,
    'leave_type' => 'Medical',
    'reason' => 'Doctor appointment',
    'start_date' => $leaveStart,
    'end_date' => $leaveEnd,
    'status' => 'pending'
]);
echo "   ✅ Leave created (ID: {$leave->id})\n";
echo "      From: {$leaveStart->format('Y-m-d (l)')} to {$leaveEnd->format('Y-m-d (l)')}\n";

// 8. Show what to do next
echo "\n" . str_repeat("=", 50) . "\n";
echo "✅ TEST DATA CREATED SUCCESSFULLY!\n";
echo str_repeat("=", 50) . "\n\n";

echo "📋 WHAT'S BEEN SET UP:\n";
echo "   • Teacher: Mr. Ahmad (Mathematics)\n";
echo "   • Relief candidates: Ms. Layla, Mr. Hassan, Ms. Fatima (all Mathematics)\n";
echo "   • Classes: 3 test classes\n";
echo "   • Timetable: Ahmad teaches Mon/Tue/Wed periods 1-3\n";
echo "   • Leave request: {$leaveStart->format('Y-m-d')} - {$leaveEnd->format('Y-m-d')}\n\n";

echo "🧪 NOW TEST IN WEB BROWSER:\n";
echo "   1. Go to: http://localhost:8000/login\n";
echo "   2. Login as: kp@school.com / password\n";
echo "   3. Go to: Leave Management → Approve Leaves\n";
echo "   4. Find leave request for Mr. Ahmad\n";
echo "   5. Click APPROVE\n";
echo "   6. System will automatically create relief assignments\n";
echo "   7. Go to: Relief Module → Relief Dashboard\n";
echo "   8. You should see relief assignments for Ms. Layla, Mr. Hassan, or Ms. Fatima\n\n";

echo "❓ IF STILL NO RELIEF:\n";
echo "   Run this in Tinker:\n";
echo "   \\\$leave = \\App\\Models\\LeaveRequest::find({$leave->id});\n";
echo "   \\\$reliefs = \\App\\Models\\ReliefAssignment::where('absent_teacher_id', {$ahmad->id})->get();\n";
echo "   echo 'Reliefs: ' . \\\$reliefs->count();\n\n";

