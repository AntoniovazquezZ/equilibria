<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Chore extends Model
{
    protected $fillable = [
        'user_id',
        'title',
        'is_completed',
        'date',
        'completed_at',
    ];

    protected $casts = [
        'date' => 'date',
        'is_completed' => 'boolean',
        'completed_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the user that owns the chore
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope for today's chores
     */
    public function scopeToday($query)
    {
        return $query->whereDate('date', now()->toDateString());
    }

    /**
     * Scope for completed chores
     */
    public function scopeCompleted($query)
    {
        return $query->where('is_completed', true);
    }

    /**
     * Scope for pending chores
     */
    public function scopePending($query)
    {
        return $query->where('is_completed', false);
    }

    /**
     * Get unique chore titles for a user (templates)
     */
    public static function getTemplates($userId)
    {
        return self::where('user_id', $userId)
            ->select('title')
            ->distinct()
            ->pluck('title');
    }
}
