<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Enhanced Relief System - Database Schema
     * Implements 8-step professional workflow with complete audit trail
     */
    public function up(): void
    {
        // STEP 1 & 2: LEAVE REQUEST & SUBMISSION
        if (!Schema::hasTable('leave_requests')) {
            Schema::create('leave_requests', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('teacher_id');
                $table->string('leave_type'); // medical, personal, training, maternity, compassion
                $table->date('start_date');
                $table->date('end_date');
                $table->string('status')->default('pending'); // pending, approved, rejected, cancelled
                $table->text('reason')->nullable();
                $table->text('relief_instructions')->nullable();

                // STEP 3: APPROVAL INFO
                $table->unsignedBigInteger('approved_by')->nullable(); // admin/kp who approved
                $table->timestamp('approved_at')->nullable();
                $table->text('approval_notes')->nullable();
                $table->unsignedBigInteger('rejected_by')->nullable();
                $table->timestamp('rejected_at')->nullable();
                $table->text('rejection_reason')->nullable();

                // WORKFLOW TRACKING
                $table->string('workflow_status')->default('submitted'); // submitted, in_review, approved, relief_generated, completed
                $table->timestamp('submitted_at')->default(now());

                $table->timestamps();
                $table->softDeletes();

                $table->foreign('teacher_id')->references('id')->on('teachers')->onDelete('cascade');
                $table->foreign('approved_by')->references('id')->on('users')->onDelete('set null');
                $table->foreign('rejected_by')->references('id')->on('users')->onDelete('set null');

                $table->index(['teacher_id', 'status']);
                $table->index(['start_date', 'end_date']);
                $table->index(['workflow_status']);
            });
        }

        // STEP 4: RELIEF GAPS - Track identified uncovered periods
        if (!Schema::hasTable('relief_gaps')) {
            Schema::create('relief_gaps', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('leave_request_id');
                $table->unsignedBigInteger('timetable_id');
                $table->unsignedBigInteger('absent_teacher_id');
                $table->date('gap_date');
                $table->string('period'); // e.g., "Period 1", "Period 2"
                $table->time('start_time');
                $table->time('end_time');
                $table->string('subject');
                $table->unsignedBigInteger('class_id')->nullable();

                // GAP STATUS
                $table->string('status')->default('pending'); // pending, assigned, manual_review, excluded
                $table->text('notes')->nullable();
                $table->string('reason_excluded')->nullable(); // if excluded

                $table->timestamps();
                $table->softDeletes();

                $table->foreign('leave_request_id')->references('id')->on('leave_requests')->onDelete('cascade');
                $table->foreign('timetable_id')->references('id')->on('timetables')->onDelete('cascade');
                $table->foreign('absent_teacher_id')->references('id')->on('teachers')->onDelete('cascade');

                $table->index(['leave_request_id', 'status']);
                $table->index(['gap_date', 'status']);
            });
        }

        // STEP 5: RELIEF MATCHING & SCORING
        if (!Schema::hasTable('relief_candidates')) {
            Schema::create('relief_candidates', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('relief_gap_id');
                $table->unsignedBigInteger('relief_teacher_id');

                // SCORING COMPONENTS
                $table->integer('base_score')->default(1000);
                $table->integer('workload_penalty')->default(0); // -100 per relief this week
                $table->integer('distance_penalty')->default(0);
                $table->integer('reliability_bonus')->default(0);
                $table->integer('preference_bonus')->default(0);
                $table->integer('final_score');

                // CANDIDATE STATUS
                $table->string('status')->default('available'); // available, assigned, rejected, not_selected
                $table->text('qualification_notes')->nullable();
                $table->boolean('same_subject')->default(true);
                $table->boolean('available_at_time')->default(true);
                $table->boolean('under_workload_cap')->default(true);
                $table->integer('current_reliefs_this_week')->default(0);

                // SCORING TIMESTAMP
                $table->timestamp('scored_at');
                $table->string('scoring_reason')->nullable(); // why this score

                $table->timestamps();

                $table->foreign('relief_gap_id')->references('id')->on('relief_gaps')->onDelete('cascade');
                $table->foreign('relief_teacher_id')->references('id')->on('teachers')->onDelete('cascade');

                $table->index(['relief_gap_id', 'final_score']);
                $table->unique(['relief_gap_id', 'relief_teacher_id']);
            });
        }

        // STEP 5-6: RELIEF ASSIGNMENT (from gap + candidate)
        if (!Schema::hasTable('relief_assignments')) {
            Schema::create('relief_assignments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('relief_gap_id');
                $table->unsignedBigInteger('leave_request_id');
                $table->unsignedBigInteger('timetable_id');
                $table->unsignedBigInteger('absent_teacher_id');
                $table->unsignedBigInteger('relief_teacher_id')->nullable();

                $table->date('date');
                $table->string('period');
                $table->time('start_time');
                $table->time('end_time');
                $table->string('subject');

                // STEP 5: AUTO-ASSIGNMENT vs MANUAL REVIEW
                $table->string('assignment_method')->default('pending'); // auto_assigned, manual_assigned, pending_manual_review
                $table->string('status')->default('pending_assignment'); 
                    // pending_assignment, assigned, pending_confirmation, confirmed, completed, cancelled

                // ASSIGNMENT INFO
                $table->unsignedBigInteger('assigned_by')->nullable(); // who made the assignment (system or user)
                $table->timestamp('assigned_at')->nullable();
                $table->text('assignment_notes')->nullable();
                $table->integer('candidate_score')->nullable(); // from relief_candidates

                // STEP 6: NOTIFICATION TRACKING
                $table->timestamp('notification_sent_at')->nullable();
                $table->string('notification_channel')->nullable(); // email, sms, in_app
                $table->boolean('notification_acknowledged')->default(false);
                $table->timestamp('acknowledged_at')->nullable();

                // STEP 7: EXECUTION TRACKING
                $table->string('execution_status')->default('pending'); // pending, confirmed, in_progress, completed, no_show, cancelled
                $table->timestamp('confirmation_deadline')->nullable();
                $table->timestamp('confirmed_at')->nullable();
                $table->timestamp('check_in_at')->nullable(); // when relief teacher arrived
                $table->timestamp('check_out_at')->nullable(); // when relief teacher left
                $table->text('execution_notes')->nullable();

                // STEP 8: AUDIT & COMPLETION
                $table->timestamp('completed_at')->nullable();
                $table->text('completion_notes')->nullable();
                $table->string('completion_quality')->nullable(); // excellent, good, fair, poor
                $table->text('quality_feedback')->nullable();

                // WORKLOAD TRACKING
                $table->integer('relief_count_this_week')->default(0);
                $table->integer('relief_count_this_month')->default(0);
                $table->integer('relief_count_this_year')->default(0);

                $table->timestamps();
                $table->softDeletes();

                $table->foreign('relief_gap_id')->references('id')->on('relief_gaps')->onDelete('cascade');
                $table->foreign('leave_request_id')->references('id')->on('leave_requests')->onDelete('cascade');
                $table->foreign('timetable_id')->references('id')->on('timetables')->onDelete('cascade');
                $table->foreign('absent_teacher_id')->references('id')->on('teachers')->onDelete('cascade');
                $table->foreign('relief_teacher_id')->references('id')->on('teachers')->onDelete('set null');
                $table->foreign('assigned_by')->references('id')->on('users')->onDelete('set null');

                $table->index(['date', 'status']);
                $table->index(['relief_teacher_id', 'status']);
                $table->index(['absent_teacher_id', 'status']);
                $table->index(['assignment_method', 'status']);
                $table->index(['execution_status']);
            });
        }

        // STEP 8: AUDIT TRAIL - Track all state changes
        if (!Schema::hasTable('relief_audit_log')) {
            Schema::create('relief_audit_log', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('relief_assignment_id')->nullable();
                $table->unsignedBigInteger('leave_request_id')->nullable();

                $table->string('action'); // submitted, approved, rejected, gap_identified, candidate_scored, assigned, notified, confirmed, completed
                $table->string('status_before')->nullable();
                $table->string('status_after')->nullable();
                $table->unsignedBigInteger('user_id')->nullable(); // who performed the action
                $table->string('user_role')->nullable(); // teacher, admin, kp, system
                $table->text('details')->nullable(); // JSON details
                $table->string('ip_address')->nullable();

                $table->timestamp('performed_at');
                $table->timestamps();

                $table->foreign('relief_assignment_id')->references('id')->on('relief_assignments')->onDelete('cascade');
                $table->foreign('leave_request_id')->references('id')->on('leave_requests')->onDelete('cascade');
                $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');

                $table->index(['relief_assignment_id', 'performed_at']);
                $table->index(['leave_request_id', 'performed_at']);
                $table->index(['action', 'performed_at']);
            });
        }

        // TEACHER LEAVE BALANCE - Track remaining leave
        if (!Schema::hasTable('teacher_leave_balance')) {
            Schema::create('teacher_leave_balance', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('teacher_id');
                $table->year('year');
                $table->string('leave_type'); // medical, personal, training, maternity, compassion

                // ALLOCATION & USAGE
                $table->integer('allocated_days');
                $table->integer('used_days')->default(0);
                $table->integer('remaining_days');
                $table->integer('pending_days')->default(0); // approved but not yet used
                $table->integer('carryover_from_previous')->default(0);
                $table->integer('carryover_to_next')->default(0);

                // TRACKING
                $table->timestamp('reset_date')->nullable(); // when balance was reset
                $table->timestamp('last_updated')->nullable();
                $table->text('notes')->nullable();

                $table->timestamps();

                $table->foreign('teacher_id')->references('id')->on('teachers')->onDelete('cascade');
                $table->unique(['teacher_id', 'year', 'leave_type']);
                $table->index(['teacher_id', 'year']);
            });
        }

        // RELIEF NOTIFICATIONS - Track all notifications sent
        if (!Schema::hasTable('relief_notifications')) {
            Schema::create('relief_notifications', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('relief_assignment_id')->nullable();
                $table->unsignedBigInteger('leave_request_id')->nullable();
                $table->unsignedBigInteger('recipient_user_id');

                $table->string('notification_type'); 
                    // leave_submitted, leave_approved, leave_rejected, relief_assigned, relief_confirmed, relief_completed, etc
                $table->string('channel'); // email, sms, in_app, push
                $table->string('subject')->nullable();
                $table->text('body');

                // DELIVERY STATUS
                $table->string('status')->default('pending'); // pending, sent, failed, bounced, read
                $table->timestamp('sent_at')->nullable();
                $table->timestamp('read_at')->nullable();
                $table->text('delivery_notes')->nullable();

                // RECIPIENT INFO
                $table->string('recipient_type'); // teacher, admin, kp, relief_teacher, absent_teacher
                $table->string('recipient_contact')->nullable(); // email or phone

                // ACTION LINK
                $table->string('action_url')->nullable();
                $table->string('action_text')->nullable();

                $table->timestamps();
                $table->softDeletes();

                $table->foreign('relief_assignment_id')->references('id')->on('relief_assignments')->onDelete('set null');
                $table->foreign('leave_request_id')->references('id')->on('leave_requests')->onDelete('set null');
                $table->foreign('recipient_user_id')->references('id')->on('users')->onDelete('cascade');

                $table->index(['recipient_user_id', 'status']);
                $table->index(['notification_type', 'created_at']);
                $table->index(['channel', 'status']);
            });
        }

        // REPORTING & ANALYTICS - Aggregate data for reporting
        if (!Schema::hasTable('relief_statistics')) {
            Schema::create('relief_statistics', function (Blueprint $table) {
                $table->id();
                $table->date('report_date');
                $table->string('period'); // day, week, month, year

                // ABSENCE STATS
                $table->integer('total_absences')->default(0);
                $table->integer('approved_absences')->default(0);
                $table->integer('pending_absences')->default(0);
                $table->integer('rejected_absences')->default(0);

                // RELIEF STATS
                $table->integer('total_gaps_created')->default(0);
                $table->integer('auto_assigned')->default(0);
                $table->integer('manual_assigned')->default(0);
                $table->integer('pending_assignment')->default(0);
                $table->integer('completed_reliefs')->default(0);
                $table->integer('no_show_reliefs')->default(0);

                // COVERAGE RATE
                $table->decimal('coverage_percentage', 5, 2)->default(0);
                $table->integer('uncovered_periods')->default(0);

                // TEACHER STATS
                $table->integer('teachers_on_leave')->default(0);
                $table->integer('relief_teachers_used')->default(0);

                // WORKLOAD DISTRIBUTION
                $table->decimal('avg_reliefs_per_teacher', 8, 2)->default(0);
                $table->integer('max_reliefs_single_teacher')->default(0);
                $table->integer('min_reliefs_single_teacher')->default(0);

                // COST TRACKING
                $table->decimal('estimated_relief_cost', 10, 2)->default(0);
                $table->decimal('premium_relief_cost', 10, 2)->default(0); // overtime/agency

                // NOTIFICATION STATS
                $table->integer('notifications_sent')->default(0);
                $table->integer('notifications_failed')->default(0);
                $table->integer('notifications_acknowledged')->default(0);

                $table->timestamps();

                $table->unique(['report_date', 'period']);
                $table->index(['report_date', 'period']);
            });
        }

        // UNITIME SYNC - Track synchronization with UniTime
        if (!Schema::hasTable('unitime_sync_logs')) {
            Schema::create('unitime_sync_logs', function (Blueprint $table) {
                $table->id();
                $table->string('sync_type'); // timetable, classes, instructors, rooms
                $table->string('status')->default('pending'); // pending, in_progress, completed, failed
                $table->timestamp('started_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->integer('records_processed')->default(0);
                $table->integer('records_created')->default(0);
                $table->integer('records_updated')->default(0);
                $table->integer('records_failed')->default(0);
                $table->text('error_message')->nullable();
                $table->text('sync_details')->nullable(); // JSON

                $table->timestamps();

                $table->index(['sync_type', 'status']);
                $table->index(['started_at']);
            });
        }

        // UNITIME MAPPING - Map internal tables to UniTime
        if (!Schema::hasTable('unitime_mappings')) {
            Schema::create('unitime_mappings', function (Blueprint $table) {
                $table->id();
                $table->string('entity_type'); // teacher, class, room, timetable
                $table->unsignedBigInteger('local_id');
                $table->string('unitime_id');
                $table->string('unitime_external_id')->nullable();

                // MAPPING METADATA
                $table->text('mapping_data')->nullable(); // JSON additional data
                $table->timestamp('mapped_at');
                $table->timestamp('last_synced_at')->nullable();
                $table->string('sync_status')->default('in_sync'); // in_sync, out_of_sync, needs_update

                $table->timestamps();

                $table->unique(['entity_type', 'local_id']);
                $table->unique(['entity_type', 'unitime_id']);
                $table->index(['entity_type', 'sync_status']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('unitime_mappings');
        Schema::dropIfExists('unitime_sync_logs');
        Schema::dropIfExists('relief_statistics');
        Schema::dropIfExists('relief_notifications');
        Schema::dropIfExists('teacher_leave_balance');
        Schema::dropIfExists('relief_audit_log');
        Schema::dropIfExists('relief_assignments');
        Schema::dropIfExists('relief_candidates');
        Schema::dropIfExists('relief_gaps');
        Schema::dropIfExists('leave_requests');
    }
};
