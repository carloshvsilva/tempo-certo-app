<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Infraction extends Model
{
    protected $fillable = [
        'title',
        'emoji',
        'points_penalty',
        'is_active',
    ];

    protected $casts = [
        'points_penalty' => 'float',
        'is_active' => 'boolean',
    ];
}
