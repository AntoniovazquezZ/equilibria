<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExerciseLog extends Model
{
    protected $fillable = [
        'exercise_id',
        'date',
        'sets',
        'reps',
        'weight',
        'notes',
    ];

    protected $casts = [
        'date' => 'date',
        'sets' => 'integer',
        'reps' => 'integer',
        'weight' => 'decimal:2',
    ];

    /**
     * Get the exercise this log belongs to
     */
    public function exercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class);
    }

    /**
     * Scope to filter by date
     */
    public function scopeForDate($query, $date)
    {
        return $query->whereDate('date', $date);
    }

    /**
     * Scope to get recent logs
     */
    public function scopeRecent($query, $days = 30)
    {
        return $query->where('date', '>=', now()->subDays($days));
    }
}
