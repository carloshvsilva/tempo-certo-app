<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Currency extends Model
{
    protected $fillable = [
        'name',
        'plural',
        'emoji',
        'minutes_per_unit',
        'is_active',
    ];

    protected $casts = [
        'minutes_per_unit' => 'integer',
        'is_active' => 'boolean',
    ];

    public function labelFor(float $amount): string
    {
        return abs($amount) === 1.0 ? $this->name : ($this->plural ?: $this->name);
    }
}
