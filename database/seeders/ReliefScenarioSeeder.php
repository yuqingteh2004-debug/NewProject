<?php

namespace Database\Seeders;

use App\Models\ReliefAssignment;
use App\Models\SystemNotification;
use App\Models\Teacher;
use App\Models\Timetable;
use App\Models\User;
use App\Services\ReliefAlgorithm;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class ReliefScenarioSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('🎯 Starting Relief Scenario Seeder for Ahmad...');

        // Get or create Ahmad
        $ahmad = Teacher::where('email', 'ahmad@school.edu.my')->first();
        if (!$ahmad) {
            $this->command->warn('⚠️  Ahmad not found. Creating Ahmad...');
            $ahmad = Teacher::create([
                'staff_id' => 'STF-2024-001',
                'name' => 'Mr. Ahmad Hassan',
                'email' => 'ahmad@school.edu.my',
                'phone' => '+60-12-3456789',
                'subject' => 'Science',
                'department' => 'Science Department',
                'role' => 'teacher',
                'is_hod' => false,
                'is_exempt' => false,
                'max_relief_per_week' => 5,
            ]);

            // Create corresponding user
            User::updateOrCreate(
                ['email' => 'ahmad@school.edu.my'],
                [
                    'name' => 'Mr. Ahmad Hassan',
                    'password' => bcrypt('password'),
                    'role' => 'teacher',
                    'teacher_id' => $ahmad->id,
                ]
            );
        }

        // Get or create other Science teachers for relief
        $reliefTeachers = $this->ensureReliefTeachers();

        // Get admin user for audit trail
        $admin = User::where('role', 'admin')->orWhere('role', 'kp')->first();
        $assignedBy = $admin ? $admin->id : 1;

        // Create realistic absence scenarios
        $this->createAbsenceScenarios($ahmad, $reliefTeachers, $assignedBy);

        $this->command->info('✅ Relief Scenario Seeder completed successfully!');
        $this->command->info('📊 Relief assignments have been created with notifications.');
    }

    /**
     * Ensure we have enough Science teachers for relief assignments
     */
    private function ensureReliefTeachers(): array
    {
        $reliefTeachers = Teacher::where('subject', 'Science')
            ->where('is_exempt', false)
            ->where('email', '!=', 'ahmad@school.edu.my')
            ->limit(3)
            ->get()
            ->toArray();

        // If we don't have enough relief teachers, create them
        if (count($reliefTeachers) < 3) {
            $teacherData = [
                [
                    'staff_id' => 'STF-2024-002',
                    'name' => 'Ms. Sarah Lee',
                    'email' => 'sarah.lee@school.edu.my',
                    'phone' => '+60-12-9876543',
                    'subject' => 'Science',
                    'department' => 'Science Department',
                ],
                [
                    'staff_id' => 'STF-2024-003',
                    'name' => 'Mr. Rajesh Kumar',
                    'email' => 'rajesh.kumar@school.edu.my',
                    'phone' => '+60-16-2468135',
                    'subject' => 'Science',
                    'department' => 'Science Department',
                ],
                [
                    'staff_id' => 'STF-2024-004',
                    'name' => 'Ms. Nur Azizah',
                    'email' => 'nur.azizah@school.edu.my',
                    'phone' => '+60-18-1357924',
                    'subject' => 'Science',
                    'department' => 'Science Department',
                ],
            ];

            foreach ($teacherData as $data) {
                $teacher = Teacher::updateOrCreate(
                    ['email' => $data['email']],
                    array_merge($data, [
                        'role' => 'teacher',
                        'is_hod' => false,
                        'is_exempt' => false,
                        'max_relief_per_week' => 5,
                    ])
                );

                // Create corresponding user
                User::updateOrCreate(
                    ['email' => $data['email']],
                    [
                        'name' => $data['name'],
                        'password' => bcrypt('password'),
                        'role' => 'teacher',
                        'teacher_id' => $teacher->id,
                    ]
                );

                $reliefTeachers[] = $teacher->toArray();
            }
        }

        return $reliefTeachers;
    }

    /**
     * Create realistic absence scenarios with relief assignments
     */
    private function createAbsenceScenarios($ahmad, $reliefTeachers, $assignedBy): void
    {
        $reliefAlgorithm = new ReliefAlgorithm();
        $today = Carbon::now()->startOfDay();

        // Scenario 1: Medical Leave - Next Monday (5 days from now)
        $medicalLeaveDate = $today->clone()->addDays(7 - $today->dayOfWeek)->startOfWeek()->addDays(1);
        if ($medicalLeaveDate->isPast()) {
            $medicalLeaveDate->addWeek();
        }

        $this->command->info("📋 Creating medical leave for: {$medicalLeaveDate->format('Y-m-d (l)')}");
        $this->createAbsenceWithReliefs(
            $ahmad,
            $reliefTeachers,
            $assignedBy,
            $medicalLeaveDate,
            'Medical - Doctor\'s appointment',
            'The teacher had a doctor\'s appointment for routine checkup.'
        );

        // Scenario 2: Training/Professional Development - Wednesday
        $trainingDate = $medicalLeaveDate->clone()->addDays(2);
        $this->command->info("📋 Creating training day for: {$trainingDate->format('Y-m-d (l)')}");
        $this->createAbsenceWithReliefs(
            $ahmad,
            $reliefTeachers,
            $assignedBy,
            $trainingDate,
            'Training - Professional Development',
            'Teacher attending annual professional development workshop at district office.'
        );

        // Scenario 3: Personal Leave - Friday
        $personalLeaveDate = $trainingDate->clone()->addDays(2);
        $this->command->info("📋 Creating personal leave for: {$personalLeaveDate->format('Y-m-d (l)')}");
        $this->createAbsenceWithReliefs(
            $ahmad,
            $reliefTeachers,
            $assignedBy,
            $personalLeaveDate,
            'Personal - Family matter',
            'Teacher has urgent family matter to attend to.'
        );

        // Scenario 4: Extended Medical (Multiple Days Next Week)
        $extendedMedicalStart = $medicalLeaveDate->clone()->addWeek();
        $this->command->info("📋 Creating extended medical leave from: {$extendedMedicalStart->format('Y-m-d')} to +2 days");
        for ($i = 0; $i < 3; $i++) {
            $this->createAbsenceWithReliefs(
                $ahmad,
                $reliefTeachers,
                $assignedBy,
                $extendedMedicalStart->clone()->addDays($i),
                'Medical - Extended Recovery',
                'Teacher recovering from illness. Extended medical leave.'
            );
        }
    }

    /**
     * Create an absence scenario with timetable entries and relief assignments
     */
    private function createAbsenceWithReliefs($ahmad, $reliefTeachers, $assignedBy, $date, $reason, $notes): void
    {
        $reliefAlgorithm = new ReliefAlgorithm();
        $dayOfWeek = ucfirst(strtolower($date->format('l')));

        // Get Ahmad's timetable for this day of week
        $ahmadTimetables = Timetable::where('teacher_id', $ahmad->id)
            ->where('day', $dayOfWeek)
            ->where('status', 'active')
            ->get();

        if ($ahmadTimetables->isEmpty()) {
            $this->command->warn("   ⚠️  No timetable entries found for Ahmad on {$dayOfWeek}");
            // Create sample timetable entry for demo
            $ahmadClass = $ahmad->schoolClasses()->first();
            if (!$ahmadClass) {
                $this->command->warn("   ⚠️  Ahmad has no assigned classes. Skipping.");
                return;
            }

            $room = $ahmadClass->room;
            if (!$room) {
                $room = \App\Models\Room::first();
            }

            $ahmadTimetables = collect([
                Timetable::updateOrInsert(
                    [
                        'teacher_id' => $ahmad->id,
                        'day' => $dayOfWeek,
                        'period' => 5,
                    ],
                    [
                        'class_id' => $ahmadClass->id,
                        'room_id' => $room->id,
                        'subject' => 'Science',
                        'start_time' => '10:30',
                        'end_time' => '11:10',
                        'status' => 'active',
                        'generated_by' => 'relief_scenario',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                ),
            ]);
        }

        // Create relief assignments for each of Ahmad's classes on this day
        foreach ($ahmadTimetables as $timetable) {
            $status = rand(1, 3) === 1 ? 'pending' : 'assigned';
            $reliefTeacher = null;
            $assignedAt = null;
            $completedAt = null;

            if ($status === 'assigned') {
                $reliefTeacher = collect($reliefTeachers)->random();
                $assignedAt = now()->subHours(rand(1, 24));
                // Some completed, some not
                if (rand(1, 2) === 1) {
                    $completedAt = $assignedAt->clone()->addMinutes(70);
                }
            }

            $relief = ReliefAssignment::create([
                'timetable_id' => $timetable->id,
                'absent_teacher_id' => $ahmad->id,
                'relief_teacher_id' => $reliefTeacher ? $reliefTeacher['id'] : null,
                'date' => $date,
                'reason' => $reason,
                'status' => $status,
                'relief_count_this_week' => $reliefTeacher ? rand(1, 4) : 0,
                'notes' => $notes,
                'assigned_by' => $status === 'assigned' ? $assignedBy : null,
                'assigned_at' => $assignedAt,
                'completed_at' => $completedAt,
            ]);

            // Create system notifications
            $this->createReliefNotifications($relief, $timetable, $reliefTeacher);

            $this->command->line(
                "   ✓ {$timetable->subject} ({$timetable->start_time} - {$timetable->end_time}): " .
                ($status === 'assigned' ? "Assigned to {$reliefTeacher['name']}" : "Pending assignment")
            );
        }
    }

    /**
     * Create system notifications for relief assignments
     */
    private function createReliefNotifications($relief, $timetable, $reliefTeacher): void
    {
        // Notification for absent teacher
        SystemNotification::create([
            'type' => 'relief_absence_recorded',
            'title' => 'Absence Recorded',
            'message' => "Your absence on {$relief->date->format('Y-m-d')} for {$timetable->subject} has been recorded. Reason: {$relief->reason}",
            'severity' => 'info',
            'user_id' => $relief->absentTeacher->users()->first()?->id,
            'data' => [
                'relief_id' => $relief->id,
                'teacher_name' => $relief->absentTeacher->name,
                'date' => $relief->date->toDateString(),
            ],
        ]);

        if ($relief->status === 'assigned' && $reliefTeacher) {
            // Notification for relief teacher
            $reliefTeacherUser = User::where('teacher_id', $reliefTeacher['id'])->first();
            if ($reliefTeacherUser) {
                SystemNotification::create([
                    'type' => 'relief_assigned',
                    'title' => 'Relief Assignment',
                    'message' => "You have been assigned relief duty on {$relief->date->format('Y-m-d')} at {$timetable->start_time} for {$timetable->subject} (Class: {$timetable->schoolClass?->class_name}). Covering for {$relief->absentTeacher->name}.",
                    'severity' => 'success',
                    'user_id' => $reliefTeacherUser->id,
                    'action_url' => "/relief/{$relief->id}",
                    'data' => [
                        'relief_id' => $relief->id,
                        'period_time' => "{$timetable->start_time} - {$timetable->end_time}",
                        'absent_teacher' => $relief->absentTeacher->name,
                        'subject' => $timetable->subject,
                    ],
                ]);
            }

            // Notification for admin
            $admin = User::where('role', 'admin')->orWhere('role', 'kp')->first();
            if ($admin) {
                SystemNotification::create([
                    'type' => 'relief_confirmed',
                    'title' => 'Relief Confirmed',
                    'message' => "{$reliefTeacher['name']} has been assigned to cover {$relief->absentTeacher->name}'s class on {$relief->date->format('Y-m-d')}.",
                    'severity' => 'success',
                    'user_id' => $admin->id,
                    'data' => [
                        'relief_id' => $relief->id,
                    ],
                ]);
            }
        } else if ($relief->status === 'pending') {
            // Notification for admin when pending
            $admin = User::where('role', 'admin')->orWhere('role', 'kp')->first();
            if ($admin) {
                SystemNotification::create([
                    'type' => 'relief_pending',
                    'title' => 'Relief Assignment Pending',
                    'message' => "No relief teacher available for {$relief->absentTeacher->name}'s {$timetable->subject} class on {$relief->date->format('Y-m-d')} at {$timetable->start_time}. Please assign manually.",
                    'severity' => 'warning',
                    'user_id' => $admin->id,
                    'action_url' => "/relief/{$relief->id}/assign",
                    'data' => [
                        'relief_id' => $relief->id,
                    ],
                ]);
            }
        }
    }
}
