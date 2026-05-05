<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class YoutubeVideo extends Model
{
    protected $fillable = [
        'youtube_video_id',
        'title',
        'channel_id',
        'channel_title',
        'channel_subscribers',
        'published_at',
        'duration_seconds',
        'view_count',
        'like_count',
        'comment_count',
        'thumbnail_url',
        'language',
        'tags',
        'fetched_at',
    ];

    protected $casts = [
        'tags' => 'array',
        'published_at' => 'datetime',
        'fetched_at' => 'datetime',
        'view_count' => 'integer',
        'like_count' => 'integer',
        'comment_count' => 'integer',
        'channel_subscribers' => 'integer',
        'duration_seconds' => 'integer',
    ];

    public function snapshots(): HasMany
    {
        return $this->hasMany(VideoSnapshot::class, 'youtube_video_id', 'youtube_video_id');
    }

    public function isShort(): bool
    {
        return $this->duration_seconds < 180;
    }
}
