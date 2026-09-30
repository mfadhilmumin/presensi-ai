<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchoolProfile extends Model
{
    protected $fillable = [
        'name',
        'logo',
        'address',
    ];

    protected $casts = [
        'name' => 'string',
        'logo' => 'string',
        'address' => 'string',
    ];
}
