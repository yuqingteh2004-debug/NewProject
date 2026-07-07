<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TimetableVersion extends Model
{
    protected $table = 'timetable_versions';

    protected $fillable = [
        'version_name',
        'status',
        'description',
        'source',
        'xml_content',
    ];

    public function entries(): HasMany
    {
        return $this->hasMany(TimetableVersionEntry::class, 'version_id');
    }
}
