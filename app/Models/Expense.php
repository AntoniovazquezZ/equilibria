<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    protected $fillable = [
        'user_id',
        'account_id',
        'description',
        'category',
        'amount',
        'expense_date',
        'payment_method',
        'notes',
        'status',
        'is_installment',
        'installments_total',
        'installments_paid',
        'installment_amount',
        'installment_start_date',
        'next_installment_date',
    ];

    protected $casts = [
        'expense_date' => 'date',
        'amount' => 'decimal:2',
        'is_installment' => 'boolean',
        'installment_amount' => 'decimal:2',
        'installment_start_date' => 'date',
        'next_installment_date' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /**
     * Check if this expense is paid in installments
     */
    public function isInstallment(): bool
    {
        return $this->is_installment === true;
    }

    /**
     * Get remaining installments
     */
    public function getRemainingInstallments(): int
    {
        if (!$this->isInstallment()) {
            return 0;
        }
        return $this->installments_total - $this->installments_paid;
    }

    /**
     * Check if installment is fully paid
     */
    public function isFullyPaid(): bool
    {
        if (!$this->isInstallment()) {
            return true;
        }
        return $this->installments_paid >= $this->installments_total;
    }

    /**
     * Get total remaining amount to pay
     */
    public function getRemainingAmount(): float
    {
        if (!$this->isInstallment()) {
            return 0;
        }
        return $this->installment_amount * $this->getRemainingInstallments();
    }
}
