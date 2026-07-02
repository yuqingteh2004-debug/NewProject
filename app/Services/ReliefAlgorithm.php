<?php

namespace App\Services;

use Illuminate\Support\Collection;

class ReliefAlgorithm
{
    /**
     * Main algorithm: Find best relief teacher for absent teacher's class
     */
    public function assignRelief(array $absentTeacher, array $period, array $allTeachers, array $existingAssignments): ?array
    {
        // Step 1: Find qualified candidates (same subject)
        $qualified = $this->filterBySubject($allTeachers, $absentTeacher['subject']);
        
        // Step 2: Remove exempted personnel (HODs, KPs, etc)
        $eligible = $this->removeExempted($qualified);
        
        // Step 3: Remove teachers already teaching/assigned
        $available = $this->filterAvailable($eligible, $period, $existingAssignments);
        
        // Step 4: Check workload caps
        $withinCaps = $this->filterByWorkloadCap($available, $existingAssignments);
        
        // Step 5: Apply fairness scoring
        $scored = $this->scoreTeachers($withinCaps, $existingAssignments);
        
        // Step 6: Return best candidate
        return $scored->isEmpty() ? null : $scored->first();
    }

    /**
     * Filter teachers by subject match
     */
    private function filterBySubject(array $teachers, string $subject): Collection
    {
        return collect($teachers)->filter(function($teacher) use ($subject) {
            return strtolower($teacher['subject']) === strtolower($subject);
        });
    }

    /**
     * Remove exempted personnel (HOD, KP, Principal)
     */
    private function removeExempted(Collection $teachers): Collection
    {
        $exemptRoles = config('rivervale.exempt_roles', ['HOD', 'KP', 'Principal']);
        
        return $teachers->reject(function($teacher) use ($exemptRoles) {
            return in_array($teacher['role'] ?? '', $exemptRoles);
        });
    }

    /**
     * Filter teachers not already assigned/teaching in this period
     */
    private function filterAvailable(Collection $teachers, array $period, array $existingAssignments): Collection
    {
        return $teachers->filter(function($teacher) use ($period, $existingAssignments) {
            // Check if already assigned relief in this period
            $alreadyAssigned = collect($existingAssignments)->some(function($assign) use ($teacher, $period) {
                return $assign['relief_teacher_id'] == $teacher['id'] 
                    && $assign['period'] == $period['id']
                    && $assign['date'] == now()->toDateString();
            });
            
            return !$alreadyAssigned;
        });
    }

    /**
     * Check if teacher is within weekly workload cap
     */
    private function filterByWorkloadCap(Collection $teachers, array $existingAssignments): Collection
    {
        $maxPerWeek = config('rivervale.relief.max_periods_per_week', 5);
        
        return $teachers->filter(function($teacher) use ($existingAssignments, $maxPerWeek) {
            // Count relief periods for this teacher this week
            $reliefThisWeek = collect($existingAssignments)->filter(function($assign) use ($teacher) {
                return $assign['relief_teacher_id'] == $teacher['id']
                    && $this->isThisWeek($assign['date']);
            })->count();
            
            return $reliefThisWeek < $maxPerWeek;
        });
    }

    /**
     * Score teachers for fairness: prefer those with fewer reliefs assigned
     */
    private function scoreTeachers(Collection $teachers, array $existingAssignments): Collection
    {
        return $teachers->map(function($teacher) use ($existingAssignments) {
            // Count total reliefs for this teacher (lower = better)
            $reliefCount = collect($existingAssignments)->filter(function($assign) use ($teacher) {
                return $assign['relief_teacher_id'] == $teacher['id'];
            })->count();
            
            // Calculate fairness score (lower reliefs = higher score)
            $fairnessScore = 1000 - ($reliefCount * 50);
            
            return [
                ...$teacher,
                'fairness_score' => $fairnessScore,
                'relief_count_this_week' => $this->countReliefThisWeek($teacher['id'], $existingAssignments),
            ];
        })
        ->sortByDesc('fairness_score')  // Sort by highest score first
        ->values();
    }

    /**
     * Check if date is within current week
     */
    private function isThisWeek(string $date): bool
    {
        $dateObj = \Carbon\Carbon::parse($date);
        return $dateObj->isCurrentWeek();
    }

    /**
     * Count reliefs for teacher this week
     */
    private function countReliefThisWeek(int $teacherId, array $assignments): int
    {
        return collect($assignments)->filter(function($assign) use ($teacherId) {
            return $assign['relief_teacher_id'] == $teacherId
                && $this->isThisWeek($assign['date']);
        })->count();
    }

    /**
     * Validate relief assignment before saving
     */
    public function validateAssignment(array $assignment): bool
    {
        $maxPerDay = config('rivervale.relief.max_periods_per_day', 2);
        $minRest = config('rivervale.relief.min_rest_between_reliefs', 1);
        
        // Check daily cap
        if ($this->countReliefThisDay($assignment['relief_teacher_id']) >= $maxPerDay) {
            return false;
        }
        
        // Check minimum rest between reliefs
        if (!$this->hasMinimumRest($assignment, $minRest)) {
            return false;
        }
        
        return true;
    }

    /**
     * Count reliefs for teacher today
     */
    private function countReliefThisDay(int $teacherId): int
    {
        // This would query the database in real implementation
        return 0;
    }

    /**
     * Check if teacher has minimum rest between reliefs
     */
    private function hasMinimumRest(array $assignment, int $minRestPeriods): bool
    {
        // This would check timetable gaps in real implementation
        return true;
    }

    /**
     * Generate full relief for a day (auto-schedule all absences)
     */
    public function generateDailyRelief(string $date, array $allTeachers, array $absentTeachers): array
    {
        $relieveAssignments = [];
        
        foreach ($absentTeachers as $absent) {
            // Find the class this teacher teaches
            $classes = $this->findTeacherClasses($absent['id'], $date);
            
            foreach ($classes as $class) {
                // For each period, find relief
                $relief = $this->assignRelief(
                    $absent,
                    $class['period'],
                    $allTeachers,
                    $relieveAssignments
                );
                
                if ($relief) {
                    $relieveAssignments[] = [
                        'date' => $date,
                        'original_teacher_id' => $absent['id'],
                        'relief_teacher_id' => $relief['id'],
                        'class_id' => $class['id'],
                        'period' => $class['period']['id'],
                        'status' => 'assigned',
                        'assigned_at' => now(),
                    ];
                }
            }
        }
        
        return $relieveAssignments;
    }

    /**
     * Find all classes taught by teacher on given date
     */
    private function findTeacherClasses(int $teacherId, string $date): array
    {
        // This would query timetable in real implementation
        return [];
    }
}
