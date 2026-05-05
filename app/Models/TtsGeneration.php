<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TtsGeneration extends Model
{
    protected $fillable = [
        'user_id',
        'text',
        'voice',
        'format',
        'speed',
        'model',
        'audio_path',
        'srt_path',
    ];

    /**
     * Get the user that owns the TTS generation
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
