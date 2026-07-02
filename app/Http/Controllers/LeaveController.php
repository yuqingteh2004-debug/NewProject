<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class LeaveController extends Controller
{
    /**
     * Display leave management page
     */
    public function index()
    {
        // Mock leave requests for UI
        $leaveRequests = [
            ['id' => 1, 'teacher' => 'Pn. Siti Rahimah', 'type' => 'Medical Leave', 'startDate' => '2024-01-15', 'endDate' => '2024-01-17', 'status' => 'pending', 'appliedOn' => '2024-01-12'],
            ['id' => 2, 'teacher' => 'Mr. David Lim', 'type' => 'Personal Leave', 'startDate' => '2024-01-20', 'endDate' => '2024-01-20', 'status' => 'approved', 'appliedOn' => '2024-01-10'],
            ['id' => 3, 'teacher' => 'En. Rajan', 'type' => 'Professional Development', 'startDate' => '2024-02-05', 'endDate' => '2024-02-07', 'status' => 'rejected', 'appliedOn' => '2024-01-20'],
        ];

        $leaveTypes = [
            'Medical Leave',
            'Personal Leave',
            'Professional Development',
            'Official Duty',
            'Compassionate Leave',
            'Other',
        ];

        return view('leave.index', [
            'leaveRequests' => $leaveRequests,
            'leaveTypes' => $leaveTypes,
        ]);
    }

    /**
     * Store a new leave request
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'leave_type' => 'required|string',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'nullable|string|max:500',
        ]);

        // TODO: Save to database
        return redirect('/leave')->with('success', 'Leave request submitted successfully! Pending KP approval.');
    }

    /**
     * Approve a leave request (KP action)
     */
    public function approve($leaveId)
    {
        // TODO: Update database
        return redirect('/leave')->with('success', 'Leave request approved! Relief will be auto-triggered.');
    }

    /**
     * Reject a leave request (KP action)
     */
    public function reject($leaveId)
    {
        // TODO: Update database
        return redirect('/leave')->with('success', 'Leave request rejected.');
    }
}
