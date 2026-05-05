<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class YouTubeResearch extends Model
{
    protected $table = 'youtube_researches';

    protected $fillable = [
        'user_id',
        'search_term',
        'video_type',
        'results',
        'total_videos',
    ];

    protected $casts = [
        'results' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
