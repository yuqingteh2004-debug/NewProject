<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Teacher extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'staff_id', 'name', 'email', 'phone', 'subject', 
        'department', 'role', 'is_hod', 'is_exempt', 'max_relief_per_week'
    ];

    protected $casts = [
        'is_hod' => 'boolean',
        'is_exempt' => 'boolean',
    ];

    public function classes(): HasMany
    {
        return $this->hasMany(SchoolClass::class, 'teacher_id');
    }

    public function timetables(): HasMany
    {
        return $this->hasMany(Timetable::class, 'teacher_id');
    }

    public function reliefs(): HasMany
    {
        return $this->hasMany(ReliefAssignment::class, 'relief_teacher_id');
    }

    public function leaves(): HasMany
    {
        return $this->hasMany(LeaveRequest::class, 'teacher_id');
    }
}
