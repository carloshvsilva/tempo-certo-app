<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Task extends Model
{
    protected $fillable = [
        'title',
        'emoji',
        'type',
        'period',
        'points',
        'is_active',
    ];

    protected $casts = [
        'points' => 'float',
        'is_active' => 'boolean',
    ];

    public function dailyLogs(): HasMany
    {
        return $this->hasMany(TaskDailyLog::class);
    }
}
