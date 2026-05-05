<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class YouTubeDownload extends Model
{
    protected $table = 'youtube_downloads';

    protected $fillable = [
        'user_id',
        'url',
        'title',
        'file_path',
        'status',
        'error_message',
        'file_size',
        'duration',
    ];

    protected $casts = [
        'file_size' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
