<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Casts\Attribute;

class Goal extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'account_id',
        'name',
        'description',
        'target_amount',
        'current_amount',
        'currency',
        'target_date',
        'is_completed',
        'completed_at',
        'icon',
        'color',
    ];

    protected $casts = [
        'target_amount' => 'decimal:2',
        'current_amount' => 'decimal:2',
        'target_date' => 'date',
        'is_completed' => 'boolean',
        'completed_at' => 'datetime',
    ];

    /**
     * Get the user that owns the goal.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the account that owns the goal.
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /**
     * Get the progress percentage.
     */
    protected function progressPercentage(): Attribute
    {
        return Attribute::make(
            get: function () {
                return $this->target_amount > 0
                    ? ($this->current_amount / $this->target_amount) * 100
                    : 0;
            },
        );
    }

    /**
     * Get the remaining amount.
     */
    protected function remainingAmount(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->target_amount - $this->current_amount,
        );
    }
}
