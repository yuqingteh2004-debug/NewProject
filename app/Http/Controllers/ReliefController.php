<?php

namespace App\Http\Controllers;

use App\Models\ReliefAssignment;
use App\Models\LeaveRequest;
use App\Models\SystemNotification;
use App\Models\Timetable;
use App\Models\Teacher;
use App\Services\ReliefAlgorithm;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReliefController extends Controller
{
    protected $reliefAlgorithm;

    public function __construct(ReliefAlgorithm $reliefAlgorithm)
    {
        $this->reliefAlgorithm = $reliefAlgorithm;
        $this->middleware('auth');
    }

    /**
     * Display relief assignments dashboard
     * GET /relief
     */
    public function index()
    {
        $user = Auth::user();

        if ($user->isAdmin() || $user->isKP()) {
            return $this->adminDashboard();
        }

        if ($user->isTeacher()) {
            return $this->teacherDashboard();
        }

        abort(403, 'Unauthorized');
    }

    /**
     * Admin/KP View - All relief assignments
     */
    private function adminDashboard()
    {
        $today = now()->toDateString();
        
        // Today's relief assignments
        $todayReliefs = ReliefAssignment::with(['absentTeacher', 'reliefTeacher', 'timetable.schoolClass'])
            ->where('date', $today)
            ->orderBy('created_at', 'desc')
            ->get();

        // Pending reliefs (unassigned)
        $pendingReliefs = ReliefAssignment::with(['absentTeacher', 'timetable.schoolClass'])
            ->where('status', 'pending')
            ->where('date', '>=', $today)
            ->orderBy('date', 'asc')
            ->paginate(15);

        // Statistics
        $stats = [
            'today_total' => $todayReliefs->count(),
            'today_assigned' => $todayReliefs->where('status', 'assigned')->count(),
            'pending' => ReliefAssignment::where('status', 'pending')->count(),
            'this_week' => ReliefAssignment::whereBetween('date', [
                now()->startOfWeek(),
                now()->endOfWeek()
            ])->count(),
        ];

        return view('relief.admin-dashboard', [
            'todayReliefs' => $todayReliefs,
            'pendingReliefs' => $pendingReliefs,
            'stats' => $stats,
        ]);
    }

    /**
     * Teacher View - My relief assignments
     */
    private function teacherDashboard()
    {
        $user = Auth::user();

        if (!$user->teacher_id) {
            abort(403, 'Teacher account not linked to a teacher record');
        }

        $teacher = $user->teacher;
        $today = now()->toDateString();

        // My relief assignments - upcoming and past
        $myReliefs = ReliefAssignment::with(['timetable.schoolClass', 'absentTeacher'])
            ->where('relief_teacher_id', $teacher->id)
            ->where('date', '>=', $today)
            ->orderBy('date', 'asc')
            ->get();

        // My absences - approved and future
        $myAbsences = LeaveRequest::where('teacher_id', $teacher->id)
            ->where('status', 'approved')
            ->where('end_date', '>=', now())
            ->orderBy('start_date', 'asc')
            ->get();

        // Statistics
        $stats = [
            'this_week' => $myReliefs->filter(function ($relief) {
                return $relief->date >= now()->startOfWeek()->toDateString() 
                    && $relief->date <= now()->endOfWeek()->toDateString();
            })->count(),
            'completed' => ReliefAssignment::where('relief_teacher_id', $teacher->id)
                ->where('status', 'completed')
                ->where('date', '>=', now()->subDays(30)->toDateString())
                ->count(),
        ];

        return view('relief.teacher-dashboard', [
            'myReliefs' => $myReliefs,
            'myAbsences' => $myAbsences,
            'teacherName' => $teacher->name,
            'stats' => $stats,
        ]);
    }

    /**
     * Manually assign relief to a pending assignment
     * POST /relief/{id}/assign
     */
    public function manualAssign(Request $request, $reliefId)
    {
        $user = Auth::user();
        if (!$user->isAdmin() && !$user->isKP()) {
            abort(403, 'Only admin/KP can assign relief');
        }

        $validated = $request->validate([
            'relief_teacher_id' => 'required|exists:teachers,id',
        ]);

        $relief = ReliefAssignment::findOrFail($reliefId);

        // Validate status can be transitioned to assigned
        if ($relief->status !== 'pending') {
            return back()->with('error', "Cannot assign relief with status '{$relief->status}'");
        }

        try {
            // Validate the assignment doesn't violate constraints BEFORE fetching teacher
            if (!$this->reliefAlgorithm->validateManualAssignment($reliefId, $validated['relief_teacher_id'])) {
                return back()->with('error', 'Selected teacher cannot be assigned (workload cap, exemption, or other constraint)');
            }

            $reliefTeacher = Teacher::findOrFail($validated['relief_teacher_id']);

            // Assign relief with audit trail
            $relief->update([
                'relief_teacher_id' => $validated['relief_teacher_id'],
                'status' => 'assigned',
                'assigned_by' => $user->id,
                'assigned_at' => now(),
            ]);

            SystemNotification::create([
                'type' => 'relief_manual_assigned',
                'title' => 'Relief manually assigned',
                'message' => "{$reliefTeacher->name} assigned to cover " . optional($relief->absentTeacher)->name . ".",
                'severity' => 'success',
                'action_url' => '/relief',
                'data' => ['relief_assignment_id' => $relief->id],
            ]);

            // Send notification
            $this->notifyReliefTeacher($relief);

            return back()->with('success', "Relief assigned to {$reliefTeacher->name}");
        } catch (\Exception $e) {
            \Log::error("Relief assignment failed for relief ID {$reliefId}: " . $e->getMessage());
            return back()->with('error', 'Assignment failed. Please try again.');
        }
    }

    /**
     * Auto-generate relief for a specific date using algorithm
     * POST /relief/generate-daily
     */
    public function generateDaily(Request $request)
    {
        $user = Auth::user();
        if (!$user->isAdmin() && !$user->isKP()) {
            abort(403, 'Only admin/KP can generate relief');
        }

        $validated = $request->validate([
            'date' => 'nullable|date_format:Y-m-d|after_or_equal:today',
        ]);

        $date = $validated['date'] ?? now()->toDateString();

        try {
            $results = $this->reliefAlgorithm->autoAssignDailyReliefs($date, $user->id);

            $message = "Relief generation complete: {$results['assigned']} assigned";
            if ($results['failed'] > 0) {
                $message .= ", {$results['failed']} pending (unable to match constraints)";
            }

            SystemNotification::create([
                'type' => 'relief_daily_generated',
                'title' => 'Daily relief generation completed',
                'message' => "{$results['assigned']} assigned, {$results['failed']} pending, {$results['already_assigned']} already assigned for {$date}.",
                'severity' => $results['failed'] > 0 ? 'warning' : 'success',
                'action_url' => '/relief',
                'data' => ['date' => $date, 'results' => $results],
            ]);

            return back()->with('success', $message);
        } catch (\Exception $e) {
            \Log::error("Daily relief generation failed for date {$date}: " . $e->getMessage());
            return back()->with('error', 'Generation failed. Please check system logs.');
        }
    }

    /**
     * Get available teachers for manual assignment
     * GET /relief/{id}/available
     */
    public function availableTeachers($reliefId)
    {
        $user = Auth::user();
        if (!$user->isAdmin() && !$user->isKP()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $relief = ReliefAssignment::findOrFail($reliefId);
        $available = $this->reliefAlgorithm->getAvailableTeachers($relief);

        return response()->json([
            'success' => true,
            'available' => $available->map(function ($item) {
                return [
                    'id' => $item['teacher']->id,
                    'name' => $item['teacher']->name,
                    'subject' => $item['teacher']->subject,
                    'reliefs_this_week' => $item['reliefs_this_week'],
                    'available_slots' => $item['available_slots'],
                ];
            })->values(),
        ]);
    }

    /**
     * Mark relief as completed
     * POST /relief/{id}/complete
     */
    public function complete(Request $request, $reliefId)
    {
        $user = Auth::user();
        if (!$user->isTeacher()) {
            abort(403, 'Only teachers can complete reliefs');
        }

        $relief = ReliefAssignment::findOrFail($reliefId);

        // Verify the logged-in user is the relief teacher
        if ($relief->relief_teacher_id !== $user->teacher->id) {
            return back()->with('error', 'Unauthorized - this relief is not assigned to you');
        }

        // Only assigned reliefs can be marked as completed
        if ($relief->status !== 'assigned') {
            return back()->with('error', "Relief cannot be completed from status '{$relief->status}'");
        }

        $relief->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        SystemNotification::create([
            'type' => 'relief_completed',
            'title' => 'Relief marked completed',
            'message' => "{$user->teacher->name} completed a relief assignment for " . \Carbon\Carbon::parse($relief->date)->format('d M Y') . ".",
            'severity' => 'success',
            'action_url' => '/relief',
            'data' => ['relief_assignment_id' => $relief->id],
        ]);

        return back()->with('success', 'Relief marked as completed. Thank you!');
    }

    /**
     * Get relief details for a specific assignment
     * GET /relief/{id}/details
     */
    public function details($reliefId)
    {
        $user = Auth::user();
        $relief = ReliefAssignment::with(['timetable', 'absentTeacher', 'reliefTeacher'])->findOrFail($reliefId);

        if ($user->isTeacher()) {
            if (!$user->teacher_id || $relief->relief_teacher_id !== $user->teacher_id) {
                abort(403, 'You can only view relief assignments assigned to you');
            }
        } elseif (!$user->isAdmin() && !$user->isKP()) {
            abort(403, 'Unauthorized');
        }

        return view('relief.details', [
            'relief' => $relief,
        ]);
    }

    /**
     * Send notification to relief teacher
     */
    private function notifyReliefTeacher($relief)
    {
        $relief->load(['reliefTeacher', 'timetable', 'absentTeacher']);

        // Send email
        try {
            \Mail::send('emails.relief-assignment', [
                'relief' => $relief,
            ], function ($message) use ($relief) {
                $message->to($relief->reliefTeacher->email)
                    ->subject('Relief Assignment: ' . \Carbon\Carbon::parse($relief->date)->format('d M Y'));
            });
        } catch (\Exception $e) {
            \Log::error('Failed to send relief email: ' . $e->getMessage());
        }

        // TODO: Send SMS/WhatsApp notification
    }
}
