<?php

namespace App\Http\Controllers;

use App\Models\LeaveRequest;
use App\Models\Teacher;
use App\Models\TeacherLeaveBalance;
use App\Models\ReliefGap;
use App\Models\ReliefAssignment;
use App\Models\ReliefAuditLog;
use App\Models\ReliefNotification;
use App\Services\EnhancedReliefAlgorithm;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * STEP 3: MANAGER/KP REVIEWS & APPROVES
 * 
 * Handles approval workflow with:
 * - Leave balance validation
 * - Calendar conflict checking
 * - Approval/rejection decisions
 * - Automatic relief generation on approval
 */
class LeaveApprovalController extends Controller
{
    protected $reliefAlgorithm;

    public function __construct(EnhancedReliefAlgorithm $reliefAlgorithm)
    {
        $this->reliefAlgorithm = $reliefAlgorithm;
        $this->middleware('auth');
        $this->middleware('can:approve-leave')->only(['approve', 'reject']);
    }

    /**
     * Display all pending leaves for KP/Admin approval
     */
    public function index()
    {
        $user = Auth::user();

        if (!$user->isAdmin() && !$user->isKP()) {
            abort(403, 'Only Admin/KP can approve leaves');
        }

        // PENDING LEAVES
        $pendingLeaves = LeaveRequest::with(['teacher', 'approvedBy'])
            ->where('status', 'pending')
            ->where('workflow_status', '!=', 'rejected')
            ->orderBy('created_at', 'asc')
            ->paginate(20);

        // LEAVES PENDING RELIEF GENERATION
        $reliefPending = LeaveRequest::with('teacher')
            ->where('status', 'approved')
            ->where('workflow_status', 'approved')
            ->orderBy('start_date', 'asc')
            ->paginate(10);

        // STATISTICS
        $stats = [
            'pending_count' => LeaveRequest::where('status', 'pending')->count(),
            'approved_today' => LeaveRequest::where('status', 'approved')
                ->whereDate('approved_at', today())
                ->count(),
            'this_week' => LeaveRequest::where('status', 'approved')
                ->whereBetween('start_date', [now()->startOfWeek(), now()->endOfWeek()])
                ->count(),
        ];

        return view('leave-approval.index', [
            'pendingLeaves' => $pendingLeaves,
            'reliefPending' => $reliefPending,
            'stats' => $stats,
        ]);
    }

    /**
     * Show leave details for review
     */
    public function show(LeaveRequest $leave)
    {
        $this->authorize('view', $leave);

        $leave->load(['teacher', 'approvedBy', 'rejectedBy']);

        // GET LEAVE BALANCE INFO
        $leaveBalance = TeacherLeaveBalance::where('teacher_id', $leave->teacher_id)
            ->where('year', now()->year)
            ->where('leave_type', $leave->leave_type)
            ->first();

        // CHECK CONFLICTS
        $conflicts = $this->checkConflicts($leave);

        // GET TIMETABLE FOR THE PERIOD
        $affectedClasses = $this->getAffectedClasses($leave);

        return view('leave-approval.show', [
            'leave' => $leave,
            'leaveBalance' => $leaveBalance,
            'conflicts' => $conflicts,
            'affectedClasses' => $affectedClasses,
        ]);
    }

    /**
     * STEP 3: APPROVE LEAVE REQUEST
     * 
     * Checks:
     * - Leave balance available
     * - No conflicting approvals
     * - Valid date range
     * 
     * Then:
     * - Updates leave status to approved
     * - Records audit trail
     * - Triggers relief generation (Step 4-5)
     */
    public function approve(Request $request, LeaveRequest $leave)
    {
        $this->authorize('approve', $leave);

        $validated = $request->validate([
            'approval_notes' => 'nullable|string|max:1000',
            'confirmation' => 'required|accepted',
        ]);

        try {
            $user = Auth::user();

            DB::transaction(function () use ($leave, $user, $validated) {
                // VALIDATION 1: CHECK LEAVE BALANCE
                $leaveBalance = TeacherLeaveBalance::where('teacher_id', $leave->teacher_id)
                    ->where('year', now()->year)
                    ->where('leave_type', $leave->leave_type)
                    ->first();

                if (!$leaveBalance) {
                    throw new \Exception("No leave balance found for {$leave->leave_type}");
                }

                $daysRequested = $this->calculateWorkingDays($leave->start_date, $leave->end_date);
                $availableDays = $leaveBalance->remaining_days - $leaveBalance->pending_days;

                if ($daysRequested > $availableDays) {
                    throw new \Exception(
                        "Insufficient leave balance. Requested: {$daysRequested} days, " .
                        "Available: {$availableDays} days"
                    );
                }

                // VALIDATION 2: CHECK CONFLICTS
                $conflicts = $this->checkConflicts($leave);
                if ($conflicts['critical']) {
                    throw new \Exception("Critical conflict: {$conflicts['description']}");
                }

                // VALIDATION 3: CHECK FOR BLACKOUT DATES
                $blackoutDates = $this->getBlackoutDates();
                if ($this->hasBlackoutDateConflict($leave, $blackoutDates)) {
                    throw new \Exception("Leave conflicts with blackout dates or critical period");
                }

                // ✅ APPROVAL GRANTED
                $leave->update([
                    'status' => 'approved',
                    'workflow_status' => 'approved',
                    'approved_by' => $user->id,
                    'approved_at' => now(),
                    'approval_notes' => $validated['approval_notes'] ?? null,
                ]);

                // UPDATE LEAVE BALANCE (mark as pending)
                $leaveBalance->increment('pending_days', $daysRequested);
                $leaveBalance->touch('last_updated');

                // AUDIT LOG - STEP 3 COMPLETION
                $this->logAuditTrail(
                    leave_request_id: $leave->id,
                    action: 'approved',
                    status_before: 'pending',
                    status_after: 'approved',
                    user_id: $user->id,
                    user_role: $user->getRole(),
                    details: [
                        'approver' => $user->name,
                        'approval_notes' => $validated['approval_notes'] ?? null,
                        'days_requested' => $daysRequested,
                        'remaining_balance' => $availableDays - $daysRequested,
                    ]
                );

                // SEND NOTIFICATION TO TEACHER
                $this->notifyApproval($leave, $user);

                // TRIGGER STEP 4: RELIEF GAP GENERATION
                // This will identify all uncovered periods and create relief_gaps
                $this->triggerReliefGeneration($leave, $user);
            });

            return back()->with('success', 
                "Leave approved for {$leave->teacher->name}. Relief generation triggered.");

        } catch (\Exception $e) {
            return back()->with('error', 'Approval failed: ' . $e->getMessage());
        }
    }

    /**
     * STEP 3: REJECT LEAVE REQUEST
     * 
     * Records rejection with reason
     * Notifies teacher
     * Maintains audit trail
     */
    public function reject(Request $request, LeaveRequest $leave)
    {
        $this->authorize('approve', $leave);

        $validated = $request->validate([
            'rejection_reason' => 'required|string|max:1000',
            'confirmation' => 'required|accepted',
        ]);

        try {
            $user = Auth::user();

            DB::transaction(function () use ($leave, $user, $validated) {
                $leave->update([
                    'status' => 'rejected',
                    'workflow_status' => 'rejected',
                    'rejected_by' => $user->id,
                    'rejected_at' => now(),
                    'rejection_reason' => $validated['rejection_reason'],
                ]);

                // AUDIT LOG
                $this->logAuditTrail(
                    leave_request_id: $leave->id,
                    action: 'rejected',
                    status_before: 'pending',
                    status_after: 'rejected',
                    user_id: $user->id,
                    user_role: $user->getRole(),
                    details: [
                        'rejection_reason' => $validated['rejection_reason'],
                    ]
                );

                // NOTIFY TEACHER
                ReliefNotification::create([
                    'leave_request_id' => $leave->id,
                    'recipient_user_id' => $leave->teacher->users()->first()->id,
                    'notification_type' => 'leave_rejected',
                    'channel' => 'email',
                    'body' => "Your leave request from {$leave->start_date->format('M d')} to " .
                        "{$leave->end_date->format('M d')} has been rejected.\n\n" .
                        "Reason: {$validated['rejection_reason']}",
                    'recipient_type' => 'teacher',
                    'status' => 'pending',
                ]);
            });

            return back()->with('success', 
                "Leave request rejected for {$leave->teacher->name}");

        } catch (\Exception $e) {
            return back()->with('error', 'Rejection failed: ' . $e->getMessage());
        }
    }

    /**
     * Check for conflicts (other approved leaves, etc.)
     */
    private function checkConflicts(LeaveRequest $leave): array
    {
        $conflicts = [
            'critical' => false,
            'warnings' => [],
            'description' => '',
        ];

        // CHECK FOR OVERLAPPING APPROVED LEAVES
        $overlappingLeaves = LeaveRequest::where('teacher_id', $leave->teacher_id)
            ->where('status', 'approved')
            ->where('id', '!=', $leave->id)
            ->whereBetween('start_date', [$leave->start_date, $leave->end_date])
            ->orWhereBetween('end_date', [$leave->start_date, $leave->end_date])
            ->get();

        if ($overlappingLeaves->isNotEmpty()) {
            $conflicts['critical'] = true;
            $conflicts['description'] = "Already has approved leave during this period";
        }

        // CHECK FOR CRITICAL EVENTS
        $criticalEvents = $this->getCriticalEvents();
        if ($this->dateRangeOverlaps($leave->start_date, $leave->end_date, $criticalEvents)) {
            $conflicts['warnings'][] = "Overlaps with exam period or critical event";
        }

        // CHECK STAFFING ADEQUACY
        $expectedLeaveDuring = LeaveRequest::where('status', 'approved')
            ->whereBetween('start_date', [$leave->start_date, $leave->end_date])
            ->orWhereBetween('end_date', [$leave->start_date, $leave->end_date])
            ->count() + 1; // including this one

        if ($expectedLeaveDuring > 5) { // threshold
            $conflicts['warnings'][] = "Too many staff on leave during this period";
        }

        return $conflicts;
    }

    /**
     * Get classes affected by this leave
     */
    private function getAffectedClasses(LeaveRequest $leave)
    {
        $classes = [];
        $currentDate = $leave->start_date->copy();

        while ($currentDate <= $leave->end_date) {
            if ($currentDate->isWeekday()) {
                $dayName = strtolower($currentDate->format('l'));
                $classesOnDay = \App\Models\Timetable::with('schoolClass', 'room')
                    ->where('teacher_id', $leave->teacher_id)
                    ->whereRaw('LOWER(day) = ?', [$dayName])
                    ->where('status', 'active')
                    ->get();

                foreach ($classesOnDay as $class) {
                    $classes[] = [
                        'date' => $currentDate->toDateString(),
                        'day_name' => $currentDate->format('l'),
                        'class' => $class,
                        'period' => $class->period,
                        'time' => "{$class->start_time} - {$class->end_time}",
                    ];
                }
            }
            $currentDate->addDay();
        }

        return $classes;
    }

    /**
     * STEP 4: TRIGGER RELIEF GAP GENERATION
     * 
     * Identifies all uncovered periods and creates relief_gaps
     */
    private function triggerReliefGeneration(LeaveRequest $leave, $approver)
    {
        $leave->update(['workflow_status' => 'relief_generated']);

        $currentDate = $leave->start_date->copy();
        $gapsCreated = 0;

        while ($currentDate <= $leave->end_date) {
            if ($currentDate->isWeekday()) {
                $dayName = strtolower($currentDate->format('l'));

                // Find all classes teacher teaches on this day
                $classes = \App\Models\Timetable::where('teacher_id', $leave->teacher_id)
                    ->whereRaw('LOWER(day) = ?', [$dayName])
                    ->where('status', 'active')
                    ->get();

                foreach ($classes as $class) {
                    // CREATE RELIEF GAP (STEP 4)
                    $gap = ReliefGap::create([
                        'leave_request_id' => $leave->id,
                        'timetable_id' => $class->id,
                        'absent_teacher_id' => $leave->teacher_id,
                        'gap_date' => $currentDate->toDateString(),
                        'period' => "Period {$class->period}",
                        'start_time' => $class->start_time,
                        'end_time' => $class->end_time,
                        'subject' => $class->subject,
                        'class_id' => $class->class_id,
                        'status' => 'pending',
                    ]);

                    // AUDIT: Gap identified
                    $this->logAuditTrail(
                        leave_request_id: $leave->id,
                        action: 'gap_identified',
                        details: [
                            'class_id' => $class->id,
                            'date' => $currentDate->toDateString(),
                            'subject' => $class->subject,
                        ]
                    );

                    $gapsCreated++;
                }
            }

            $currentDate->addDay();
        }

        // Now trigger relief matching algorithm (STEP 5)
        // This will run the matching algorithm asynchronously
        if ($gapsCreated > 0) {
            \Illuminate\Support\Facades\Queue::push(
                new \App\Jobs\GenerateReliefAssignmentsJob($leave->id)
            );
        }
    }

    /**
     * Send approval notification to teacher
     */
    private function notifyApproval(LeaveRequest $leave, $approver)
    {
        $teacher = $leave->teacher->users()->first();
        if (!$teacher) return;

        ReliefNotification::create([
            'leave_request_id' => $leave->id,
            'recipient_user_id' => $teacher->id,
            'notification_type' => 'leave_approved',
            'channel' => 'email',
            'subject' => 'Leave Request Approved',
            'body' => "Your leave request from {$leave->start_date->format('M d, Y')} to " .
                "{$leave->end_date->format('M d, Y')} has been approved by {$approver->name}.\n\n" .
                "Relief coverage is being arranged. You will receive confirmation once assigned.",
            'recipient_type' => 'teacher',
            'action_url' => "/leave/{$leave->id}",
            'status' => 'pending',
        ]);
    }

    /**
     * Calculate working days (excluding weekends)
     */
    private function calculateWorkingDays($startDate, $endDate): int
    {
        $days = 0;
        $current = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);

        while ($current <= $end) {
            if ($current->isWeekday()) {
                $days++;
            }
            $current->addDay();
        }

        return $days;
    }

    /**
     * Get blackout dates when leave not allowed
     */
    private function getBlackoutDates(): array
    {
        // TODO: Load from config or database
        return [];
    }

    /**
     * Get critical events/exam periods
     */
    private function getCriticalEvents(): array
    {
        // TODO: Load from calendar
        return [];
    }

    /**
     * Check if date range overlaps with critical events
     */
    private function dateRangeOverlaps($start, $end, $events): bool
    {
        // TODO: Implement overlap logic
        return false;
    }

    /**
     * Has blackout date conflict
     */
    private function hasBlackoutDateConflict($leave, $blackouts): bool
    {
        // TODO: Implement blackout check
        return false;
    }

    /**
     * Log audit trail entry
     */
    private function logAuditTrail(
        ?int $leave_request_id = null,
        ?int $relief_assignment_id = null,
        string $action = '',
        ?string $status_before = null,
        ?string $status_after = null,
        ?int $user_id = null,
        ?string $user_role = null,
        ?array $details = null
    ) {
        ReliefAuditLog::create([
            'leave_request_id' => $leave_request_id,
            'relief_assignment_id' => $relief_assignment_id,
            'action' => $action,
            'status_before' => $status_before,
            'status_after' => $status_after,
            'user_id' => $user_id,
            'user_role' => $user_role,
            'details' => $details ? json_encode($details) : null,
            'performed_at' => now(),
            'ip_address' => request()->ip(),
        ]);
    }
}
