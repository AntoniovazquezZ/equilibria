<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Transcription extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'original_filename',
        'audio_path',
        'transcription',
        'segments',
        'language',
        'duration',
        'status',
        'error_message',
    ];

    protected $casts = [
        'segments' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /**
     * Get the user that owns the transcription
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the audio URL
     */
    public function getAudioUrlAttribute(): string
    {
        return asset('storage/' . $this->audio_path);
    }
}
