<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class YoutubeChannel extends Model
{
    protected $fillable = [
        'youtube_channel_id',
        'title',
        'subscriber_count',
        'video_count',
        'total_view_count',
        'average_views',
        'thumbnail_url',
        'country',
        'fetched_at',
    ];

    protected $casts = [
        'fetched_at' => 'datetime',
        'subscriber_count' => 'integer',
        'video_count' => 'integer',
        'total_view_count' => 'integer',
        'average_views' => 'integer',
    ];
}
