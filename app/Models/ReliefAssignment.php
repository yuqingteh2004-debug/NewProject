<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReliefAssignment extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'timetable_id', 'absent_teacher_id', 'relief_teacher_id',
        'date', 'reason', 'status', 'relief_count_this_week', 'notes',
        'assigned_by', 'assigned_at', 'completed_at'
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function timetable(): BelongsTo
    {
        return $this->belongsTo(Timetable::class);
    }

    public function absentTeacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'absent_teacher_id');
    }

    public function reliefTeacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'relief_teacher_id');
    }

    /**
     * Scope: Get pending relief assignments
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope: Get assigned relief
     */
    public function scopeAssigned($query)
    {
        return $query->where('status', 'assigned');
    }

    /**
     * Scope: Get today's relief
     */
    public function scopeToday($query)
    {
        return $query->where('date', today());
    }
}
