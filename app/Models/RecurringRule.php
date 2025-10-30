<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class RecurringRule extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'account_id',
        'category_id',
        'merchant_id',
        'name',
        'description',
        'amount',
        'currency',
        'type',
        'frequency',
        'interval',
        'start_date',
        'end_date',
        'next_date',
        'is_active',
        'auto_create',
        'notify_days_before',
        'last_generated_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'interval' => 'integer',
        'start_date' => 'date',
        'end_date' => 'date',
        'next_date' => 'date',
        'is_active' => 'boolean',
        'auto_create' => 'boolean',
        'notify_days_before' => 'integer',
        'last_generated_at' => 'datetime',
    ];

    /**
     * Get the user that owns the recurring rule.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the account that owns the recurring rule.
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /**
     * Get the category that owns the recurring rule.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Get the merchant that owns the recurring rule.
     */
    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    /**
     * Get the transactions for the recurring rule.
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * Scope a query to only include active recurring rules.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope a query to only include due recurring rules.
     */
    public function scopeDue(Builder $query): Builder
    {
        return $query->where('next_date', '<=', now()->toDateString());
    }
}
