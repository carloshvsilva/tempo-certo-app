<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LedgerEntry extends Model
{
    protected $fillable = [
        'entry_type',
        'reference_id',
        'short_label',
        'description',
        'emoji',
        'amount_points',
        'total_minutes',
        'currency_name_snapshot',
        'currency_plural_snapshot',
        'currency_emoji_snapshot',
        'minutes_per_unit_snapshot',
        'created_by',
    ];

    protected $casts = [
        'amount_points' => 'float',
        'total_minutes' => 'integer',
        'minutes_per_unit_snapshot' => 'integer',
    ];
}
