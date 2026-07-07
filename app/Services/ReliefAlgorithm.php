<?php

namespace App\Services;

use App\Models\LeaveRequest;
use App\Models\ReliefAssignment;
use App\Models\SystemNotification;
use App\Models\Teacher;
use App\Models\Timetable;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class ReliefAlgorithm
{
    /**
     * Find the best same-subject teacher who is free in the exact uncovered period.
     */
    public function findBestRelief(ReliefAssignment $relief): ?Teacher
    {
        $relief->loadMissing(['timetable.schoolClass', 'absentTeacher']);

        if (!$relief->timetable || !$relief->absentTeacher) {
            return null;
        }

        $candidates = Teacher::where('subject', $relief->timetable->subject)
            ->where('id', '!=', $relief->absent_teacher_id)
            ->where('is_exempt', false)
            ->get()
            ->filter(fn (Teacher $teacher) => $this->isTeacherFreeForRelief($teacher, $relief))
            ->filter(fn (Teacher $teacher) => $this->isWithinWeeklyCap($teacher, $relief));

        if ($candidates->isEmpty()) {
            return null;
        }

        return $candidates
            ->map(function (Teacher $teacher) use ($relief) {
                $reliefThisWeek = $this->weeklyReliefCount($teacher, $relief);

                return [
                    'teacher' => $teacher,
                    'score' => 1000 - ($reliefThisWeek * 100),
                ];
            })
            ->sortByDesc('score')
            ->first()['teacher'] ?? null;
    }

    /**
     * Assign the best available teacher to one uncovered relief period.
     */
    public function assignBestRelief(ReliefAssignment $relief, ?int $assignedBy = null): ?Teacher
    {
        if ($relief->status === 'assigned' && $relief->relief_teacher_id) {
            return $relief->reliefTeacher;
        }

        $bestTeacher = $this->findBestRelief($relief);

        if (!$bestTeacher) {
            $this->createReliefNotification(
                $relief,
                'relief_pending',
                'Relief assignment pending',
                'No same-subject teacher is free for this period yet.',
                'warning'
            );

            return null;
        }

        $weekCount = $this->weeklyReliefCount($bestTeacher, $relief) + 1;

        $relief->update([
            'relief_teacher_id' => $bestTeacher->id,
            'status' => 'assigned',
            'relief_count_this_week' => $weekCount,
            'assigned_by' => $assignedBy,
            'assigned_at' => now(),
        ]);

        $this->createReliefNotification(
            $relief->fresh(['timetable.schoolClass', 'absentTeacher', 'reliefTeacher']),
            'relief_assigned',
            'Relief teacher assigned',
            "{$bestTeacher->name} assigned to cover {$relief->absentTeacher->name}.",
            'success'
        );

        return $bestTeacher;
    }

    /**
     * Auto-assign all pending reliefs for a specific date.
     */
    public function autoAssignDailyReliefs(string $date, ?int $assignedBy = null): array
    {
        $results = [
            'assigned' => 0,
            'failed' => 0,
            'already_assigned' => 0,
        ];

        $pendingReliefs = ReliefAssignment::whereDate('date', $date)
            ->whereIn('status', ['pending', 'assigned'])
            ->with(['timetable.schoolClass', 'absentTeacher', 'reliefTeacher'])
            ->get();

        foreach ($pendingReliefs as $relief) {
            if ($relief->status === 'assigned' && $relief->relief_teacher_id) {
                $results['already_assigned']++;
                continue;
            }

            if ($this->assignBestRelief($relief, $assignedBy)) {
                $results['assigned']++;
            } else {
                $results['failed']++;
            }
        }

        return $results;
    }

    /**
     * Validate if a manual relief assignment is allowed.
     */
    public function validateManualAssignment($reliefId, $teacherId): bool
    {
        $relief = ReliefAssignment::with('timetable')->findOrFail($reliefId);
        $teacher = Teacher::findOrFail($teacherId);

        if ($teacher->is_exempt) {
            return false;
        }

        if (!$relief->timetable || $teacher->subject !== $relief->timetable->subject) {
            return false;
        }

        return $this->isTeacherFreeForRelief($teacher, $relief)
            && $this->isWithinWeeklyCap($teacher, $relief);
    }

    /**
     * Get available same-subject teachers for manual assignment.
     */
    public function getAvailableTeachers(ReliefAssignment $relief): Collection
    {
        $relief->loadMissing('timetable');

        if (!$relief->timetable) {
            return collect();
        }

        return Teacher::where('is_exempt', false)
            ->where('subject', $relief->timetable->subject)
            ->where('id', '!=', $relief->absent_teacher_id)
            ->get()
            ->map(function (Teacher $teacher) use ($relief) {
                $reliefThisWeek = $this->weeklyReliefCount($teacher, $relief);
                $freeAtPeriod = $this->isTeacherFreeForRelief($teacher, $relief);
                $withinCap = $reliefThisWeek < $teacher->max_relief_per_week;

                return [
                    'teacher' => $teacher,
                    'reliefs_this_week' => $reliefThisWeek,
                    'available_slots' => $teacher->max_relief_per_week - $reliefThisWeek,
                    'free_at_period' => $freeAtPeriod,
                    'can_assign' => $freeAtPeriod && $withinCap,
                ];
            })
            ->filter(fn (array $item) => $item['can_assign']);
    }

    private function isTeacherFreeForRelief(Teacher $teacher, ReliefAssignment $relief): bool
    {
        $relief->loadMissing('timetable');

        if (!$relief->timetable) {
            return false;
        }

        $date = Carbon::parse($relief->date);
        $day = strtolower($relief->timetable->day ?: $date->format('l'));
        $period = $relief->timetable->period;

        $hasClass = Timetable::where('teacher_id', $teacher->id)
            ->where('status', 'active')
            ->where('period', $period)
            ->whereRaw('LOWER(day) = ?', [$day])
            ->exists();

        if ($hasClass) {
            return false;
        }

        $hasRelief = ReliefAssignment::where('relief_teacher_id', $teacher->id)
            ->whereDate('date', $date->toDateString())
            ->where('status', 'assigned')
            ->whereHas('timetable', function ($query) use ($period) {
                $query->where('period', $period);
            })
            ->exists();

        if ($hasRelief) {
            return false;
        }

        return ! LeaveRequest::where('teacher_id', $teacher->id)
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $date->toDateString())
            ->whereDate('end_date', '>=', $date->toDateString())
            ->exists();
    }

    private function isWithinWeeklyCap(Teacher $teacher, ReliefAssignment $relief): bool
    {
        return $this->weeklyReliefCount($teacher, $relief) < $teacher->max_relief_per_week;
    }

    private function weeklyReliefCount(Teacher $teacher, ReliefAssignment $relief): int
    {
        $date = Carbon::parse($relief->date);

        return ReliefAssignment::where('relief_teacher_id', $teacher->id)
            ->whereBetween('date', [
                $date->copy()->startOfWeek()->toDateString(),
                $date->copy()->endOfWeek()->toDateString(),
            ])
            ->where('status', 'assigned')
            ->count();
    }

    private function createReliefNotification(ReliefAssignment $relief, string $type, string $title, string $message, string $severity): void
    {
        $relief->loadMissing(['timetable.schoolClass', 'absentTeacher', 'reliefTeacher']);

        $className = optional(optional($relief->timetable)->schoolClass)->class_name ?? 'Class';
        $subject = optional($relief->timetable)->subject ?? 'Subject';
        $period = optional($relief->timetable)->period ?? '-';

        SystemNotification::create([
            'type' => $type,
            'title' => $title,
            'message' => "{$className} {$subject}, period {$period}: {$message}",
            'severity' => $severity,
            'action_url' => '/relief',
            'data' => [
                'relief_assignment_id' => $relief->id,
                'date' => Carbon::parse($relief->date)->toDateString(),
                'class' => $className,
                'subject' => $subject,
                'period' => $period,
            ],
        ]);
    }
}
