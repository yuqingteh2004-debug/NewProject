<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimetableVersionEntry extends Model
{
    protected $table = 'timetable_version_entries';

    protected $fillable = [
        'version_id',
        'class_code',
        'teacher_staff_id',
        'room_number',
        'subject',
        'day',
        'period',
        'start_time',
        'end_time',
    ];

    public function version(): BelongsTo
    {
        return $this->belongsTo(TimetableVersion::class, 'version_id');
    }
}
