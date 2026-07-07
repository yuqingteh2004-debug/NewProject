#!/usr/bin/env php
<?php
/**
 * DIAGNOSTIC SCRIPT - Check why relief assignments are not showing
 * Run this: php artisan tinker < diagnostic.php
 * Or copy-paste into: php artisan tinker
 */

echo "\n🔍 RELIEF SYSTEM DIAGNOSTIC SCRIPT\n";
echo "=====================================\n\n";

// Check 1: Does Mr. Ahmad exist?
echo "1️⃣  Checking Mr. Ahmad's record...\n";
$ahmad = \App\Models\Teacher::where('name', 'like', '%Ahmad%')->first();
if ($ahmad) {
    echo "   ✅ Found: {$ahmad->name} (ID: {$ahmad->id}, Subject: {$ahmad->subject})\n";
} else {
    echo "   ❌ NOT FOUND - No teacher named Ahmad\n";
    echo "   Available teachers:\n";
    \App\Models\Teacher::limit(5)->get()->each(fn($t) => echo "      - {$t->name} (Subject: {$t->subject})\n");
}

// Check 2: Does Ahmad have timetable entries?
echo "\n2️⃣  Checking Ahmad's timetable entries...\n";
if ($ahmad) {
    $timetableCount = \App\Models\Timetable::where('teacher_id', $ahmad->id)->count();
    echo "   Total timetable entries for Ahmad: $timetableCount\n";

    if ($timetableCount > 0) {
        echo "   Sample entries:\n";
        \App\Models\Timetable::where('teacher_id', $ahmad->id)->limit(5)->get()->each(function($t) {
            echo "      - {$t->day} Period {$t->period}: {$t->subject} (Class ID: {$t->class_id})\n";
        });
    } else {
        echo "   ⚠️  WARNING: Ahmad has NO timetable entries!\n";
        echo "   This means when Ahmad takes leave, there are no periods to create relief for.\n";
    }
}

// Check 3: Are there other Physics/same-subject teachers?
echo "\n3️⃣  Checking available same-subject teachers...\n";
if ($ahmad) {
    $sameSubject = \App\Models\Teacher::where('subject', $ahmad->subject)
        ->where('id', '!=', $ahmad->id)
        ->count();
    echo "   Teachers with subject '{$ahmad->subject}': $sameSubject\n";

    if ($sameSubject > 0) {
        echo "   Available relief candidates:\n";
        \App\Models\Teacher::where('subject', $ahmad->subject)
            ->where('id', '!=', $ahmad->id)
            ->limit(5)
            ->get()
            ->each(fn($t) => echo "      - {$t->name}\n");
    } else {
        echo "   ⚠️  WARNING: NO other teachers with subject '{$ahmad->subject}'!\n";
        echo "   This means relief cannot be automatically assigned.\n";
    }
}

// Check 4: Check recent leave requests for Ahmad
echo "\n4️⃣  Checking leave requests for Ahmad...\n";
if ($ahmad) {
    $leaves = \App\Models\LeaveRequest::where('teacher_id', $ahmad->id)
        ->orderBy('created_at', 'desc')
        ->limit(5)
        ->get();

    echo "   Recent leaves for Ahmad:\n";
    if ($leaves->isEmpty()) {
        echo "      ❌ No leave requests found\n";
    } else {
        $leaves->each(function($l) {
            echo "      - {$l->start_date->format('Y-m-d')} to {$l->end_date->format('Y-m-d')}: {$l->leave_type} (Status: {$l->status})\n";
        });
    }
}

// Check 5: Check relief assignments for Ahmad's recent leaves
echo "\n5️⃣  Checking relief assignments...\n";
if ($ahmad && !$leaves->isEmpty()) {
    $leave = $leaves->first();
    $reliefs = \App\Models\ReliefAssignment::where('absent_teacher_id', $ahmad->id)
        ->get();

    echo "   Relief assignments for Ahmad: " . $reliefs->count() . "\n";
    if ($reliefs->isEmpty()) {
        echo "   ❌ NO relief assignments found!\n";
        echo "   This could mean:\n";
        echo "      1. Leave not approved yet\n";
        echo "      2. No timetable entries for leave dates\n";
        echo "      3. No same-subject teachers available\n";
    } else {
        echo "   ✅ Found relief assignments:\n";
        $reliefs->each(function($r) {
            $relief = $r->reliefTeacher ? $r->reliefTeacher->name : "UNASSIGNED";
            echo "      - Date: {$r->date} | Status: {$r->status} | Relief: $relief\n";
        });
    }
}

// Check 6: Check database tables exist
echo "\n6️⃣  Verifying database tables...\n";
$tables = [
    'teachers',
    'timetables',
    'leave_requests',
    'relief_assignments',
];

foreach ($tables as $table) {
    $exists = \Illuminate\Support\Facades\Schema::hasTable($table);
    $status = $exists ? "✅" : "❌";
    echo "   $status $table\n";
}

// Check 7: Show how to fix
echo "\n7️⃣  HOW TO FIX:\n";
echo "   If no relief appears after approving leave:\n\n";
echo "   OPTION A: Create test data\n";
echo "   ─────────────────────────\n";
echo "   Run in Tinker:\n";
echo "   include 'tests/create_test_data.php';\n\n";

echo "   OPTION B: Manually trigger relief\n";
echo "   ──────────────────────────────────\n";
echo "   \\\$leave = \\App\\Models\\LeaveRequest::find(LEAVE_ID);\n";
echo "   \\\$controller = new \\App\\Http\\Controllers\\LeaveController();\n";
echo "   \\\$controller->approve(\\$leave->id);\n\n";

echo "   OPTION C: Check logs\n";
echo "   ──────────────────────\n";
echo "   tail -f storage/logs/laravel.log\n\n";

echo "=====================================\n";
echo "End of diagnostic\n\n";

