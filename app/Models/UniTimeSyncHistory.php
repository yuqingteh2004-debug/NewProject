<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UniTimeSyncHistory extends Model
{
    protected $table = 'unitime_sync_histories';

    protected $fillable = [
        'sync_type',
        'status',
        'records_count',
        'error_message',
        'details',
        'initiated_by',
    ];

    protected $casts = [
        'details' => 'array',
    ];
}
