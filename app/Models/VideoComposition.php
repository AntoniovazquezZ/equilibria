<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VideoComposition extends Model
{
    protected $fillable = [
        'user_id',
        'title',
        'template',
        'assets',
        'status',
        'progress',
        'logs',
        'error_message',
        'output_path',
        'duration_seconds',
    ];

    protected $casts = [
        'template' => 'array',
        'assets' => 'array',
        'progress' => 'integer',
        'duration_seconds' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
