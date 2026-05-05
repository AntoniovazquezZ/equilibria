<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TutorFeedback extends Model
{
    protected $table = 'tutor_feedback';

    protected $fillable = [
        'tutor_turn_id',
        'error_type',
        'position_start',
        'position_end',
        'error_text',
        'correction',
        'suggestion',
        'explanation',
        'examples',
        'phonetic_hint',
        'minimal_pairs',
        'severity',
    ];

    protected $casts = [
        'examples' => 'array',
        'minimal_pairs' => 'array',
        'severity' => 'decimal:2',
    ];

    public function turn(): BelongsTo
    {
        return $this->belongsTo(TutorTurn::class, 'tutor_turn_id');
    }

    public function isCritical(): bool
    {
        return $this->severity >= 0.7;
    }
}
