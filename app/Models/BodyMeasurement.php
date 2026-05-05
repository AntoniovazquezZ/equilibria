<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BodyMeasurement extends Model
{
    protected $fillable = [
        'user_id',
        'measurement_date',
        'weight',
        'biceps',
        'forearm',
        'chest',
        'waist',
        'thigh',
        'calf',
        'notes',
    ];

    protected $casts = [
        'measurement_date' => 'date',
        'weight' => 'decimal:2',
        'biceps' => 'decimal:2',
        'forearm' => 'decimal:2',
        'chest' => 'decimal:2',
        'waist' => 'decimal:2',
        'thigh' => 'decimal:2',
        'calf' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
