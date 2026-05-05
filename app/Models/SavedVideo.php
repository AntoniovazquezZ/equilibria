<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SavedVideo extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'youtube_video_id',
        'niche_search_id',
        'notes',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function nicheSearch(): BelongsTo
    {
        return $this->belongsTo(NicheSearch::class);
    }
}
