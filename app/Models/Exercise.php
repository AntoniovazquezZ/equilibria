<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Exercise extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'image_path',
        'day_of_week',
        'order',
        'notes',
    ];

    /**
     * Get the user that owns the exercise
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get all logs for this exercise
     */
    public function logs(): HasMany
    {
        return $this->hasMany(ExerciseLog::class);
    }

    /**
     * Get the latest log for this exercise
     */
    public function latestLog()
    {
        return $this->hasOne(ExerciseLog::class)->latestOfMany('date');
    }

    /**
     * Scope to filter by day of week
     */
    public function scopeForDay($query, $day)
    {
        return $query->where('day_of_week', $day);
    }

    /**
     * Scope to order by custom order field
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('order');
    }
}
