<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceSetting extends Model
{
    protected $fillable = [
        'entry_time',
        'late_limit',
        'exit_time',
    ];

    protected $casts = [
        'entry_time' => 'datetime:H:i',
        'late_limit' => 'datetime:H:i',
        'exit_time' => 'datetime:H:i',
    ];
}
