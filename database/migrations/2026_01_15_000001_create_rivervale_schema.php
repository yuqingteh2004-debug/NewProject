<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Teachers table
        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->string('staff_id')->unique();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('phone')->nullable();
            $table->string('subject');  // Mathematics, English, Science, etc
            $table->string('department')->nullable();  // Math Dept, Science Dept, etc
            $table->string('role')->default('teacher');  // teacher, hod, kp, admin
            $table->boolean('is_hod')->default(false);  // Head of Department
            $table->boolean('is_exempt')->default(false);  // Exempt from relief duties
            $table->integer('max_relief_per_week')->default(5);  // Workload cap
            $table->timestamps();
            $table->softDeletes();
        });

        // Rooms/Classrooms table
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->string('room_number')->unique();
            $table->string('building')->nullable();
            $table->string('level')->nullable();  // Level 4, 5, 6
            $table->integer('capacity')->default(35);
            $table->string('type')->default('classroom');  // classroom, lab, etc
            $table->timestamps();
            $table->softDeletes();
        });

        // School Classes table
        Schema::create('school_classes', function (Blueprint $table) {
            $table->id();
            $table->string('class_code')->unique();  // 4A, 4B, 5A, etc
            $table->string('class_name');  // Standard 4A
            $table->string('level');  // 4, 5, 6
            $table->unsignedBigInteger('teacher_id')->nullable();
            $table->unsignedBigInteger('room_id')->nullable();
            $table->integer('student_count')->default(35);
            $table->string('subject')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->foreign('teacher_id')->references('id')->on('teachers')->onDelete('set null');
            $table->foreign('room_id')->references('id')->on('rooms')->onDelete('set null');
        });

        // Timetable table - THE CORE TABLE
        Schema::create('timetables', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('class_id');
            $table->unsignedBigInteger('teacher_id');
            $table->unsignedBigInteger('room_id');
            $table->string('subject');
            $table->string('day');  // Monday, Tuesday, etc
            $table->integer('period');  // 1, 2, 3, etc
            $table->time('start_time');  // 07:30
            $table->time('end_time');    // 08:10
            $table->string('status')->default('active');  // active, cancelled, modified
            $table->text('notes')->nullable();
            $table->string('generated_by')->default('unitime');  // unitime, manual, system
            $table->timestamps();
            $table->softDeletes();
            $table->foreign('class_id')->references('id')->on('school_classes');
            $table->foreign('teacher_id')->references('id')->on('teachers');
            $table->foreign('room_id')->references('id')->on('rooms');
            
            // Unique constraint - no overlapping assignments
            $table->unique(['teacher_id', 'day', 'period']);
            $table->unique(['room_id', 'day', 'period']);
        });

        // Relief Assignments table
        Schema::create('relief_assignments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('timetable_id');  // Which class needs relief
            $table->unsignedBigInteger('absent_teacher_id');
            $table->unsignedBigInteger('relief_teacher_id')->nullable();
            $table->date('date');
            $table->string('reason');  // Medical, Personal, etc
            $table->string('status')->default('pending');  // pending, assigned, completed, cancelled
            $table->integer('relief_count_this_week')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->foreign('timetable_id')->references('id')->on('timetables');
            $table->foreign('absent_teacher_id')->references('id')->on('teachers');
            $table->foreign('relief_teacher_id')->references('id')->on('teachers')->onDelete('set null');
        });

        // Leave Requests table
        Schema::create('leave_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('teacher_id');
            $table->string('leave_type');  // Medical, Personal, Professional, etc
            $table->date('start_date');
            $table->date('end_date');
            $table->text('reason')->nullable();
            $table->text('relief_instructions')->nullable();
            $table->string('status')->default('pending');  // pending, approved, rejected
            $table->unsignedBigInteger('approved_by')->nullable();  // KP/Admin ID
            $table->timestamp('approved_at')->nullable();
            $table->text('approval_notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->foreign('teacher_id')->references('id')->on('teachers');
            $table->foreign('approved_by')->references('id')->on('users')->onDelete('set null');
        });

        // Audit Log table - MOE compliance
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('action');  // created, updated, deleted
            $table->string('model');  // Teacher, Class, Timetable, etc
            $table->unsignedBigInteger('model_id');
            $table->json('changes')->nullable();  // What changed
            $table->string('ip_address')->nullable();
            $table->timestamps();
            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('leave_requests');
        Schema::dropIfExists('relief_assignments');
        Schema::dropIfExists('timetables');
        Schema::dropIfExists('school_classes');
        Schema::dropIfExists('rooms');
        Schema::dropIfExists('teachers');
    }
};
