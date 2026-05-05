<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VideoImport extends Model
{
    protected $fillable = [
        'user_id',
        'title',
        'channel',
        'type',
        'views',
        'likes',
        'comments',
        'performance',
        'thumbnail_url',
        'url',
        'search_term',
        'download_status',
        'file_path',
        'file_size',
    ];

    protected $casts = [
        'views' => 'integer',
        'likes' => 'integer',
        'comments' => 'integer',
        'file_size' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
