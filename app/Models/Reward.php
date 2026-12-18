<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reward extends Model
{
    protected $fillable = [
        'title',
        'emoji',
        'duration_minutes',
        'daily_max_minutes',
        'is_active',
    ];

    protected $casts = [
        'duration_minutes' => 'integer',
        'daily_max_minutes' => 'integer',
        'is_active' => 'boolean',
    ];
}
