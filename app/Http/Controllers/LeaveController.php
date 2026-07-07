<?php

namespace App\Http\Controllers;

use App\Models\LeaveRequest;
use App\Models\Teacher;
use App\Models\ReliefAssignment;
use App\Models\SystemNotification;
use App\Models\Timetable;
use App\Services\ReliefAlgorithm;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class LeaveController extends Controller
{
    public function __construct(private ReliefAlgorithm $reliefAlgorithm)
    {
        $this->middleware('auth');
    }

    /**
     * Display leave requests - Teachers see their own, Admin sees all
     */
    public function index()
    {
        $user = Auth::user();

        if ($user->isTeacher()) {
            if (!$user->teacher_id) {
                abort(403, 'Teacher account not linked to a teacher record');
            }
            return $this->teacherView();
        }

        if ($user->isAdmin()) {
            return $this->adminView();
        }

        abort(403, 'Unauthorized');
    }

    /**
     * Teacher view - Their own leave requests
     */
    private function teacherView()
    {
        $user = Auth::user();
        $teacher = $user->teacher;

        $myLeaves = LeaveRequest::where('teacher_id', $teacher->id)
            ->orderBy('start_date', 'desc')
            ->paginate(10);

        $leaveTypes = config('rivervale.leave_types');

        return view('leave.teacher-index', [
            'myLeaves' => $myLeaves,
            'leaveTypes' => $leaveTypes,
        ]);
    }

    /**
     * KP/Admin view - All leave requests for approval
     */
    private function adminView()
    {
        $pendingLeaves = LeaveRequest::with('teacher')
            ->where('status', 'pending')
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        $approvedLeaves = LeaveRequest::with('teacher')
            ->where('status', 'approved')
            ->where('end_date', '>=', now())
            ->orderBy('start_date', 'desc')
            ->paginate(10);

        $stats = [
            'pending' => LeaveRequest::where('status', 'pending')->count(),
            'approved_this_week' => LeaveRequest::where('status', 'approved')
                ->whereBetween('start_date', [now()->startOfWeek(), now()->endOfWeek()])
                ->count(),
        ];

        return view('leave.admin-index', [
            'pendingLeaves' => $pendingLeaves,
            'approvedLeaves' => $approvedLeaves,
            'stats' => $stats,
        ]);
    }

    /**
     * Store a new leave request (Teacher submits)
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        
        if (!$user->isTeacher()) {
            abort(403, 'Only teachers can submit leave requests');
        }

        $leaveTypes = config('rivervale.leave_types');

        $validated = $request->validate([
            'leave_type' => ['required', 'string', Rule::in(array_keys($leaveTypes))],
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'nullable|string|max:500',
            'relief_instructions' => 'nullable|string|max:2000',
        ]);

        if ($validated['leave_type'] === 'maternity') {
            $startDate = \Carbon\Carbon::parse($validated['start_date']);
            $endDate = \Carbon\Carbon::parse($validated['end_date']);
            $days = $startDate->diffInDays($endDate) + 1;
            $maxDays = $leaveTypes['maternity']['max_days'];

            if ($days > $maxDays) {
                return back()
                    ->withErrors(['end_date' => "Maternity leave cannot exceed {$maxDays} days."])
                    ->withInput();
            }
        }

        try {
            $leave = LeaveRequest::create([
                'teacher_id' => $user->teacher->id,
                'leave_type' => $validated['leave_type'],
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'reason' => $validated['reason'],
                'relief_instructions' => $validated['relief_instructions'],
                'status' => 'pending',
            ]);

            SystemNotification::create([
                'type' => 'leave_submitted',
                'title' => 'Leave request submitted',
                'message' => "{$user->teacher->name} requested {$leaveTypes[$validated['leave_type']]['name']} from " .
                    Carbon::parse($validated['start_date'])->format('d M Y') . ' to ' .
                    Carbon::parse($validated['end_date'])->format('d M Y') . '.',
                'severity' => 'warning',
                'action_url' => '/leave/admin',
                'data' => ['leave_request_id' => $leave->id],
            ]);

            return back()->with('success', 'Leave request submitted successfully! Waiting for KP approval.');
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to submit leave: ' . $e->getMessage());
        }
    }

    /**
     * Approve a leave request (Admin only)
     */
    public function approve($leaveId)
    {
        $user = Auth::user();

        if (!$user->isAdmin()) {
            abort(403, 'Only Admin can approve leaves');
        }

        $leave = LeaveRequest::findOrFail($leaveId);

        try {
            $results = ['flagged' => 0, 'assigned' => 0, 'failed' => 0];

            DB::transaction(function () use ($leave, $user) {
                // Update leave status
                $leave->update([
                    'status' => 'approved',
                    'approved_by' => $user->id,
                    'approved_at' => now(),
                ]);

                // AUTO-TRIGGER RELIEF GENERATION for all dates in this leave
                $results = $this->triggerReliefForLeave($leave, $user->id);

                SystemNotification::create([
                    'type' => 'leave_approved',
                    'title' => 'Leave approved',
                    'message' => "{$leave->teacher->name} leave approved. {$results['flagged']} periods flagged, {$results['assigned']} assigned, {$results['failed']} pending.",
                    'severity' => $results['failed'] > 0 ? 'warning' : 'success',
                    'action_url' => '/relief',
                    'data' => [
                        'leave_request_id' => $leave->id,
                        'relief_results' => $results,
                    ],
                ]);
            });

            return back()->with('success', "Leave approved for {$leave->teacher->name}. Relief assignments generated and matched.");
        } catch (\Exception $e) {
            return back()->with('error', 'Approval failed: ' . $e->getMessage());
        }
    }

    /**
     * Reject a leave request (Admin only)
     */
    public function reject(Request $request, $leaveId)
    {
        $user = Auth::user();

        if (!$user->isAdmin()) {
            abort(403, 'Only Admin can reject leaves');
        }

        $leave = LeaveRequest::findOrFail($leaveId);

        $validated = $request->validate([
            'approval_notes' => 'required|string|max:500',
        ]);

        try {
            $leave->update([
                'status' => 'rejected',
                'approved_by' => $user->id,
                'approved_at' => now(),
                'approval_notes' => $validated['approval_notes'],
            ]);

            SystemNotification::create([
                'type' => 'leave_rejected',
                'title' => 'Leave request rejected',
                'message' => "{$leave->teacher->name} leave request was rejected.",
                'severity' => 'danger',
                'action_url' => '/leave/admin',
                'data' => ['leave_request_id' => $leave->id],
            ]);

            return back()->with('success', "Leave rejected for {$leave->teacher->name}.");
        } catch (\Exception $e) {
            return back()->with('error', 'Rejection failed: ' . $e->getMessage());
        }
    }

    /**
     * Auto-generate relief assignments for all dates in a leave period
     */
    private function triggerReliefForLeave($leave, ?int $assignedBy = null): array
    {
        $teacher = $leave->teacher;
        $currentDate = $leave->start_date->copy();
        $endDate = $leave->end_date->copy();
        $results = [
            'flagged' => 0,
            'assigned' => 0,
            'failed' => 0,
        ];

        // Loop through each day of the leave
        while ($currentDate <= $endDate) {
            // Only work on weekdays (Mon-Fri)
            if ($currentDate->isWeekday()) {
                $dayName = strtolower($currentDate->format('l'));

                // Find all classes this teacher teaches on this day
                $classes = Timetable::with('schoolClass')
                    ->where('teacher_id', $teacher->id)
                    ->whereRaw('LOWER(day) = ?', [$dayName])
                    ->where('status', 'active')
                    ->get();

                foreach ($classes as $class) {
                    // Check if relief already exists for this class on this date
                    $relief = ReliefAssignment::firstOrCreate(
                        [
                            'timetable_id' => $class->id,
                            'date' => $currentDate->toDateString(),
                        ],
                        [
                            'absent_teacher_id' => $teacher->id,
                            'reason' => 'Leave: ' . $leave->leave_type,
                            'status' => 'pending',
                        ]
                    );

                    if ($relief->wasRecentlyCreated) {
                        $results['flagged']++;

                        SystemNotification::create([
                            'type' => 'relief_flagged',
                            'title' => 'Empty teaching period flagged',
                            'message' => "{$teacher->name} is absent for {$class->subject} period {$class->period} on {$currentDate->format('d M Y')}.",
                            'severity' => 'warning',
                            'action_url' => '/relief',
                            'data' => [
                                'leave_request_id' => $leave->id,
                                'relief_assignment_id' => $relief->id,
                                'timetable_id' => $class->id,
                            ],
                        ]);
                    }

                    if ($relief->status === 'pending') {
                        if ($this->reliefAlgorithm->assignBestRelief($relief, $assignedBy)) {
                            $results['assigned']++;
                        } else {
                            $results['failed']++;
                        }
                    }
                }
            }

            $currentDate->addDay();
        }

        return $results;
    }

    /**
     * View leave details (for admin review)
     */
    public function show($leaveId)
    {
        $leave = LeaveRequest::with('teacher', 'approvedBy')->findOrFail($leaveId);

        return view('leave.show', [
            'leave' => $leave,
        ]);
    }
}
