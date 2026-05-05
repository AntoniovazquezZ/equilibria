<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NicheSearch extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'keywords',
        'filters',
    ];

    protected $casts = [
        'keywords' => 'array',
        'filters' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function savedVideos(): HasMany
    {
        return $this->hasMany(SavedVideo::class);
    }
}
