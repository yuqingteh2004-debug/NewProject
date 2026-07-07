<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchoolClass extends Model
{
    protected $table = 'school_classes';

    protected $fillable = [
        'class_code',
        'class_name',
        'level',
        'teacher_id',
        'room_id',
        'student_count',
        'subject',
        'number_of_slots',
        'assigned_day',
        'assigned_time',
    ];

    public function teacher()
    {
        return $this->belongsTo(Teacher::class);
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }
}
