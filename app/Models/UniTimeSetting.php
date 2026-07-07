<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UniTimeSetting extends Model
{
    protected $table = 'unitime_settings';
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'key',
        'value',
        'description',
    ];
}
