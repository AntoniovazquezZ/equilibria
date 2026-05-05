<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TutorTurn extends Model
{
    protected $fillable = [
        'tutor_session_id',
        'turn_number',
        'speaker',
        'started_at',
        'ended_at',
        'duration_ms',
        'original_text',
        'corrected_text',
        'translation',
        'fluency_score',
        'response_time_ms',
        'audio_metadata',
        'was_interrupted',
        'audio_url',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
        'audio_metadata' => 'array',
        'was_interrupted' => 'boolean',
        'fluency_score' => 'decimal:2',
        'response_time_ms' => 'decimal:2',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(TutorSession::class, 'tutor_session_id');
    }

    public function feedback(): HasMany
    {
        return $this->hasMany(TutorFeedback::class);
    }

    public function hasErrors(): bool
    {
        return $this->feedback()->count() > 0;
    }

    public function needsCorrection(): bool
    {
        return $this->speaker === 'user' && !empty($this->corrected_text) && $this->corrected_text !== $this->original_text;
    }
}
