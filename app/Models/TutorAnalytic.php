<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TutorAnalytic extends Model
{
    protected $fillable = [
        'tutor_session_id',
        'metric_type',
        'value',
        'unit',
        'metadata',
        'measured_at',
    ];

    protected $casts = [
        'metadata' => 'array',
        'measured_at' => 'datetime',
        'value' => 'decimal:4',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(TutorSession::class, 'tutor_session_id');
    }
}
