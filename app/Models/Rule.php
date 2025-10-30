<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

class Rule extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'name',
        'description',
        'priority',
        'is_active',
        'stop_processing',
        'conditions',
        'actions',
        'match_all',
        'apply_to_existing',
        'times_applied',
        'last_applied_at',
    ];

    protected $casts = [
        'priority' => 'integer',
        'is_active' => 'boolean',
        'stop_processing' => 'boolean',
        'conditions' => 'array',
        'actions' => 'array',
        'match_all' => 'boolean',
        'apply_to_existing' => 'boolean',
        'times_applied' => 'integer',
        'last_applied_at' => 'datetime',
    ];

    /**
     * Get the user that owns the rule.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope a query to only include active rules.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope a query to order rules by priority.
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('priority', 'desc');
    }
}
