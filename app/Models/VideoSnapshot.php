<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VideoSnapshot extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'youtube_video_id',
        'view_count',
        'like_count',
        'comment_count',
        'snapshot_at',
    ];

    protected $casts = [
        'snapshot_at' => 'datetime',
        'view_count' => 'integer',
        'like_count' => 'integer',
        'comment_count' => 'integer',
    ];

    public function video(): BelongsTo
    {
        return $this->belongsTo(YoutubeVideo::class, 'youtube_video_id', 'youtube_video_id');
    }
}
