<?php

namespace App\Services;

use App\Models\ReliefGap;
use App\Models\ReliefAssignment;
use App\Models\ReliefCandidate;
use App\Models\ReliefAuditLog;
use App\Models\ReliefNotification;
use App\Models\Teacher;
use App\Models\Timetable;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * STEP 5: RELIEF MATCHING ALGORITHM
 * 
 * Intelligent relief teacher matching with sophisticated scoring:
 * - Subject matching (same subject required)
 * - Schedule availability (no conflicts)
 * - Workload balance (fair distribution)
 * - Qualification matching
 * - Preference/availability bonus
 * 
 * Returns best match or flags for manual review
 */
class EnhancedReliefAlgorithm
{
    const BASE_SCORE = 1000;
    const WORKLOAD_PENALTY_MULTIPLIER = 100;
    const MAX_RELIEF_PER_WEEK = 5;
    const MAX_RELIEF_PER_DAY = 3;

    /**
     * STEP 5.1: FIND CANDIDATES FOR A RELIEF GAP
     * 
     * Filters teachers by:
     * 1. Same subject
     * 2. No schedule conflicts
     * 3. Under workload caps
     * 4. Not exempt
     * 5. Active status
     */
    public function findCandidates(ReliefGap $gap): Collection
    {
        $gap->load('timetable');
        $absentTeacher = $gap->absentTeacher;

        // Step 1: Get all teachers with same subject
        $candidates = Teacher::where('subject', $gap->subject)
            ->where('id', '!=', $absentTeacher->id)
            ->where('is_exempt', false)
            ->where('status', 'active')
            ->get();

        // Step 2: Filter by schedule availability
        $candidates = $candidates->filter(function (Teacher $teacher) use ($gap) {
            return $this->isTeacherAvailable($teacher, $gap);
        });

        // Step 3: Filter by workload caps
        $candidates = $candidates->filter(function (Teacher $teacher) use ($gap) {
            return $this->isUnderWorkloadCap($teacher, $gap);
        });

        return $candidates;
    }

    /**
     * STEP 5.2: SCORE ALL CANDIDATES
     * 
     * Scoring formula:
     * Score = 1000 (base)
     *   - (current_reliefs_this_week × 100)      [workload penalty]
     *   - distance_penalty                        [commute distance]
     *   + reliability_bonus                       [past performance]
     *   + preference_bonus                        [volunteer availability]
     */
    public function scoreCandidates(ReliefGap $gap, Collection $candidates): Collection
    {
        return $candidates->map(function (Teacher $teacher) use ($gap) {
            return $this->scoreCandidate($teacher, $gap);
        })->sortByDesc('final_score');
    }

    /**
     * Score a single candidate teacher
     */
    private function scoreCandidate(Teacher $teacher, ReliefGap $gap): array
    {
        $score = self::BASE_SCORE;
        $components = [];

        // WORKLOAD PENALTY: -100 per relief this week
        $relievsThisWeek = $this->getReliefsThisWeek($teacher, $gap->gap_date);
        $workloadPenalty = $relievsThisWeek * self::WORKLOAD_PENALTY_MULTIPLIER;
        $score -= $workloadPenalty;
        $components['workload_penalty'] = $workloadPenalty;

        // DAILY RELIEF CAP: Penalty if already has 2 reliefs this day
        $relievsToday = $this->getReliefsToday($teacher, $gap->gap_date);
        if ($relievsToday >= self::MAX_RELIEF_PER_DAY - 1) {
            $score -= 150; // Penalize if near daily cap
            $components['daily_cap_penalty'] = 150;
        }

        // DISTANCE PENALTY: -10 per km (estimate based on campus location)
        $distancePenalty = $this->calculateDistancePenalty($teacher);
        $score -= $distancePenalty;
        $components['distance_penalty'] = $distancePenalty;

        // RELIABILITY BONUS: +50 if high completion rate
        $reliabilityBonus = $this->calculateReliabilityBonus($teacher);
        $score += $reliabilityBonus;
        $components['reliability_bonus'] = $reliabilityBonus;

        // PREFERENCE BONUS: +30 if teacher previously taught this class
        $preferenceBonus = $this->calculatePreferenceBonus($teacher, $gap);
        $score += $preferenceBonus;
        $components['preference_bonus'] = $preferenceBonus;

        // SUBJECT SPECIALIZATION BONUS: +25 if advanced qualification
        $specializationBonus = $this->calculateSpecializationBonus($teacher, $gap);
        $score += $specializationBonus;
        $components['specialization_bonus'] = $specializationBonus;

        // Ensure score doesn't go negative
        $finalScore = max($score, 0);

        return [
            'teacher' => $teacher,
            'base_score' => self::BASE_SCORE,
            'components' => $components,
            'final_score' => $finalScore,
            'current_reliefs_week' => $relievsThisWeek,
            'current_reliefs_day' => $relievsToday,
        ];
    }

    /**
     * STEP 5.3: ASSIGN BEST MATCH OR FLAG FOR MANUAL REVIEW
     */
    public function assignBestRelief(ReliefGap $gap, ?int $assignedBy = null): ?Teacher
    {
        // Find candidates
        $candidates = $this->findCandidates($gap);

        if ($candidates->isEmpty()) {
            // NO AUTO-MATCH: Flag for manual review
            $gap->update([
                'status' => 'manual_review',
                'notes' => 'No same-subject teacher available'
            ]);

            // Create notification for admin
            $this->notifyAdminNoMatch($gap);

            return null;
        }

        // Score all candidates
        $scored = $this->scoreCandidates($gap, $candidates);

        // Get best match (highest score)
        $bestMatch = $scored->first();

        if (!$bestMatch || $bestMatch['final_score'] < 300) {
            // Score too low: Flag for manual review
            $gap->update([
                'status' => 'manual_review',
                'notes' => 'Best available teacher has low score or over capacity'
            ]);

            return null;
        }

        // ✅ AUTO-ASSIGNMENT SUCCESSFUL
        $reliefTeacher = $bestMatch['teacher'];

        // Save all candidates to database (for audit trail)
        $this->recordAllCandidates($gap, $scored, $bestMatch['final_score']);

        // Create relief assignment
        $relief = ReliefAssignment::create([
            'relief_gap_id' => $gap->id,
            'leave_request_id' => $gap->leave_request_id,
            'timetable_id' => $gap->timetable_id,
            'absent_teacher_id' => $gap->absent_teacher_id,
            'relief_teacher_id' => $reliefTeacher->id,
            'date' => $gap->gap_date,
            'period' => $gap->period,
            'start_time' => $gap->start_time,
            'end_time' => $gap->end_time,
            'subject' => $gap->subject,
            'assignment_method' => 'auto_assigned',
            'status' => 'assigned',
            'assigned_by' => $assignedBy,
            'assigned_at' => now(),
            'candidate_score' => $bestMatch['final_score'],
            'relief_count_this_week' => $this->getReliefsThisWeek($reliefTeacher, $gap->gap_date) + 1,
            'assignment_notes' => "Auto-assigned using intelligent matching algorithm. " .
                "Score: {$bestMatch['final_score']}/1000",
        ]);

        // Update gap status
        $gap->update(['status' => 'assigned']);

        // STEP 6: Send notification to relief teacher
        $this->notifyReliefTeacher($relief);

        // STEP 8: Log audit entry
        $this->logAssignment($relief, $bestMatch);

        return $reliefTeacher;
    }

    /**
     * Check if teacher is available at this time
     */
    private function isTeacherAvailable(Teacher $teacher, ReliefGap $gap): bool
    {
        // Check if teacher has other classes at this time
        $conflict = Timetable::where('teacher_id', $teacher->id)
            ->where('status', 'active')
            ->where('day', strtolower($gap->gap_date->format('l')))
            ->where(function ($query) use ($gap) {
                // Check time overlap
                $query->whereRaw(
                    '(start_time < ? AND end_time > ?)',
                    [$gap->end_time, $gap->start_time]
                );
            })
            ->exists();

        return !$conflict;
    }

    /**
     * Check if teacher is under workload cap
     */
    private function isUnderWorkloadCap(Teacher $teacher, ReliefGap $gap): bool
    {
        $reliefCount = $this->getReliefsThisWeek($teacher, $gap->gap_date);

        // Also check daily cap
        $dailyCount = $this->getReliefsToday($teacher, $gap->gap_date);

        return $reliefCount < self::MAX_RELIEF_PER_WEEK && $dailyCount < self::MAX_RELIEF_PER_DAY;
    }

    /**
     * Get number of reliefs teacher has this week
     */
    private function getReliefsThisWeek(Teacher $teacher, $referenceDate): int
    {
        $monday = Carbon::parse($referenceDate)->startOfWeek();
        $sunday = Carbon::parse($referenceDate)->endOfWeek();

        return ReliefAssignment::where('relief_teacher_id', $teacher->id)
            ->whereBetween('date', [$monday, $sunday])
            ->where('status', '!=', 'cancelled')
            ->count();
    }

    /**
     * Get number of reliefs teacher has today
     */
    private function getReliefsToday(Teacher $teacher, $date): int
    {
        return ReliefAssignment::where('relief_teacher_id', $teacher->id)
            ->where('date', $date)
            ->where('status', '!=', 'cancelled')
            ->count();
    }

    /**
     * Calculate distance penalty (simplified)
     */
    private function calculateDistancePenalty(Teacher $teacher): int
    {
        // TODO: Integrate with campus location mapping
        return 0; // Default: no penalty
    }

    /**
     * Calculate reliability bonus based on past performance
     */
    private function calculateReliabilityBonus(Teacher $teacher): int
    {
        $completed = ReliefAssignment::where('relief_teacher_id', $teacher->id)
            ->where('execution_status', 'completed')
            ->count();

        $noshows = ReliefAssignment::where('relief_teacher_id', $teacher->id)
            ->where('execution_status', 'no_show')
            ->count();

        $total = $completed + $noshows;
        if ($total === 0) return 25; // New teacher gets moderate bonus

        $completionRate = $completed / $total;
        if ($completionRate >= 0.95) return 50;
        if ($completionRate >= 0.90) return 35;
        if ($completionRate >= 0.80) return 20;

        return -50; // Penalty for unreliable teacher
    }

    /**
     * Calculate preference bonus (taught this class before)
     */
    private function calculatePreferenceBonus(Teacher $teacher, ReliefGap $gap): int
    {
        $previousExperience = ReliefAssignment::where('relief_teacher_id', $teacher->id)
            ->where('class_id', $gap->class_id)
            ->where('status', 'completed')
            ->count();

        if ($previousExperience >= 3) return 50;
        if ($previousExperience >= 1) return 30;

        return 0;
    }

    /**
     * Calculate specialization bonus
     */
    private function calculateSpecializationBonus(Teacher $teacher, ReliefGap $gap): int
    {
        // TODO: Check for advanced qualifications in subject
        return 0;
    }

    /**
     * Record all candidates for audit/reporting
     */
    private function recordAllCandidates(ReliefGap $gap, Collection $scored, int $bestScore): void
    {
        foreach ($scored as $candidate) {
            ReliefCandidate::create([
                'relief_gap_id' => $gap->id,
                'relief_teacher_id' => $candidate['teacher']->id,
                'base_score' => $candidate['base_score'],
                'workload_penalty' => $candidate['components']['workload_penalty'] ?? 0,
                'distance_penalty' => $candidate['components']['distance_penalty'] ?? 0,
                'reliability_bonus' => $candidate['components']['reliability_bonus'] ?? 0,
                'preference_bonus' => $candidate['components']['preference_bonus'] ?? 0,
                'final_score' => $candidate['final_score'],
                'status' => ($candidate['final_score'] === $bestScore) ? 'assigned' : 'not_selected',
                'same_subject' => true,
                'available_at_time' => true,
                'under_workload_cap' => true,
                'current_reliefs_this_week' => $candidate['current_reliefs_week'],
                'scored_at' => now(),
            ]);
        }
    }

    /**
     * STEP 6: Notify relief teacher of assignment
     */
    private function notifyReliefTeacher(ReliefAssignment $relief): void
    {
        $relief->load(['reliefTeacher', 'timetable']);
        $reliefUser = $relief->reliefTeacher->users()->first();

        if (!$reliefUser) return;

        ReliefNotification::create([
            'relief_assignment_id' => $relief->id,
            'recipient_user_id' => $reliefUser->id,
            'notification_type' => 'relief_assigned',
            'channel' => 'email',
            'subject' => 'Relief Assignment - ' . $relief->subject,
            'body' => "You have been assigned relief duty:\n\n" .
                "Date: {$relief->date->format('l, M d, Y')}\n" .
                "Period: {$relief->period}\n" .
                "Time: {$relief->start_time} - {$relief->end_time}\n" .
                "Subject: {$relief->subject}\n" .
                "Covering for: {$relief->absentTeacher->name}\n\n" .
                "Please confirm your availability within 2 hours.",
            'recipient_type' => 'relief_teacher',
            'action_url' => "/relief/{$relief->id}/confirm",
            'action_text' => 'Confirm Assignment',
            'status' => 'pending',
        ]);
    }

    /**
     * Notify admin when no match found
     */
    private function notifyAdminNoMatch(ReliefGap $gap): void
    {
        $gap->load('timetable', 'absentTeacher');

        $admins = \App\Models\User::where('role', 'admin')
            ->orWhere('role', 'kp')
            ->get();

        foreach ($admins as $admin) {
            ReliefNotification::create([
                'relief_gap_id' => $gap->id,
                'recipient_user_id' => $admin->id,
                'notification_type' => 'relief_manual_assignment_needed',
                'channel' => 'email',
                'subject' => 'Manual Relief Assignment Needed',
                'body' => "No automatic match found for relief assignment:\n\n" .
                    "Teacher: {$gap->absentTeacher->name}\n" .
                    "Date: {$gap->gap_date->format('l, M d, Y')}\n" .
                    "Subject: {$gap->subject}\n" .
                    "Time: {$gap->start_time} - {$gap->end_time}\n\n" .
                    "Please assign manually.",
                'recipient_type' => 'admin',
                'action_url' => "/relief/gaps/{$gap->id}/assign",
                'action_text' => 'Assign Relief',
                'status' => 'pending',
            ]);
        }
    }

    /**
     * Log assignment in audit trail
     */
    private function logAssignment(ReliefAssignment $relief, array $matchData): void
    {
        ReliefAuditLog::create([
            'relief_assignment_id' => $relief->id,
            'leave_request_id' => $relief->leave_request_id,
            'action' => 'assigned',
            'status_before' => 'pending',
            'status_after' => 'assigned',
            'user_role' => 'system',
            'details' => json_encode([
                'method' => 'auto_assigned',
                'algorithm_version' => '2.0',
                'scoring_components' => $matchData['components'] ?? [],
                'final_score' => $matchData['final_score'] ?? 0,
            ]),
            'performed_at' => now(),
        ]);
    }
}
