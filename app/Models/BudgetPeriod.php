<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Casts\Attribute;

class BudgetPeriod extends Model
{
    protected $fillable = [
        'budget_id',
        'start_date',
        'end_date',
        'budgeted_amount',
        'spent_amount',
        'rollover_amount',
        'is_closed',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'budgeted_amount' => 'decimal:2',
        'spent_amount' => 'decimal:2',
        'rollover_amount' => 'decimal:2',
        'is_closed' => 'boolean',
    ];

    /**
     * Get the budget that owns the budget period.
     */
    public function budget(): BelongsTo
    {
        return $this->belongsTo(Budget::class);
    }

    /**
     * Get the remaining amount.
     */
    protected function remaining(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->budgeted_amount + $this->rollover_amount - $this->spent_amount,
        );
    }

    /**
     * Get the percentage used.
     */
    protected function percentageUsed(): Attribute
    {
        return Attribute::make(
            get: function () {
                $total = $this->budgeted_amount + $this->rollover_amount;
                return $total > 0 ? ($this->spent_amount / $total) * 100 : 0;
            },
        );
    }
}
