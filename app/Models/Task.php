<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Task extends Model
{
    protected $fillable = [
        'user_id',
        'title',
        'is_today',
        'is_completed',
        'completed_at',
    ];

    protected $casts = [
        'is_today' => 'boolean',
        'is_completed' => 'boolean',
        'completed_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the user that owns the task
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope for today's tasks
     */
    public function scopeToday($query)
    {
        return $query->where('is_today', true);
    }

    /**
     * Scope for later tasks
     */
    public function scopeLater($query)
    {
        return $query->where('is_today', false);
    }

    /**
     * Scope for completed tasks
     */
    public function scopeCompleted($query)
    {
        return $query->where('is_completed', true);
    }

    /**
     * Scope for pending tasks
     */
    public function scopePending($query)
    {
        return $query->where('is_completed', false);
    }
}
