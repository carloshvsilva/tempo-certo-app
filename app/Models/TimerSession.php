<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimerSession extends Model
{
    protected $fillable = [
        'reward_id',
        'label',
        'emoji',
        'duration_minutes',
        'started_at',
        'ends_at',
        'paused_at',
        'remaining_seconds_when_paused',
        'status',
    ];

    protected $casts = [
        'duration_minutes' => 'integer',
        'started_at' => 'datetime',
        'ends_at' => 'datetime',
        'paused_at' => 'datetime',
        'remaining_seconds_when_paused' => 'integer',
    ];

    public function reward(): BelongsTo
    {
        return $this->belongsTo(Reward::class);
    }

    public function remainingSeconds(): int
    {
        if ($this->status === 'finished') {
            return 0;
        }
        if ($this->status === 'paused') {
            return max(0, (int) $this->remaining_seconds_when_paused);
        }
        return max(0, (int) now()->diffInSeconds($this->ends_at, false));
    }
}
