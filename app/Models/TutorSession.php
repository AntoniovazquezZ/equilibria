<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class TutorSession extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'session_id',
        'user_id',
        'mode',
        'language',
        'difficulty_level',
        'tutor_voice',
        'started_at',
        'ended_at',
        'duration_seconds',
        'end_reason',
        'cefr_estimated',
        'cefr_justification',
        'average_fluency',
        'total_turns',
        'interruptions_count',
        'average_response_time_ms',
        'average_jitter_ms',
        'vad_frames',
        'total_tokens_used',
        'session_config',
        'progress_summary',
        'recommendations',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
        'session_config' => 'array',
        'recommendations' => 'array',
        'average_fluency' => 'decimal:2',
        'average_response_time_ms' => 'decimal:2',
        'average_jitter_ms' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function turns(): HasMany
    {
        return $this->hasMany(TutorTurn::class);
    }

    public function analytics(): HasMany
    {
        return $this->hasMany(TutorAnalytic::class);
    }

    public function isActive(): bool
    {
        return $this->ended_at === null;
    }

    public function hasExceededLimits(int $maxDuration, int $maxTokens): bool
    {
        return $this->duration_seconds >= $maxDuration || $this->total_tokens_used >= $maxTokens;
    }

    public static function generateSessionId(): string
    {
        return 'tutor_' . uniqid() . '_' . bin2hex(random_bytes(8));
    }
}
