<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Account extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'name',
        'type',
        'initial_balance',
        'current_balance',
        'currency',
        'color',
        'icon',
        'is_active',
        'exclude_from_totals',
        'notes',
        'credit_limit',
        'credit_used',
        'available_credit',
        'card_last_four',
        'bank_name',
    ];

    protected $casts = [
        'initial_balance' => 'decimal:2',
        'current_balance' => 'decimal:2',
        'credit_limit' => 'decimal:2',
        'credit_used' => 'decimal:2',
        'available_credit' => 'decimal:2',
        'is_active' => 'boolean',
        'exclude_from_totals' => 'boolean',
    ];

    /**
     * Get the user that owns the account.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the transactions for the account.
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * Get the goals for the account.
     */
    public function goals(): HasMany
    {
        return $this->hasMany(Goal::class);
    }

    /**
     * Check if this is a credit card
     */
    public function isCreditCard(): bool
    {
        return $this->type === 'credit';
    }

    /**
     * Check if this is a debit card
     */
    public function isDebitCard(): bool
    {
        return $this->type === 'debit';
    }

    /**
     * Get available balance or credit
     */
    public function getAvailableAmount(): float
    {
        if ($this->isCreditCard()) {
            // Para crédito: límite - usado = disponible
            return ($this->credit_limit ?? 0) - ($this->credit_used ?? 0);
        }
        // Para débito: saldo actual
        return $this->current_balance;
    }

    /**
     * Add a charge (gasto) to the card
     */
    public function addCharge(float $amount): void
    {
        if ($this->isCreditCard()) {
            $this->credit_used += $amount;
            $this->available_credit = $this->getAvailableAmount();
        } else {
            $this->current_balance -= $amount;
        }
        $this->save();
    }

    /**
     * Add a payment (pago/ingreso) to the card
     */
    public function addPayment(float $amount): void
    {
        if ($this->isCreditCard()) {
            // Pago a tarjeta de crédito reduce el saldo usado
            $this->credit_used -= $amount;
            // No puede ser negativo
            if ($this->credit_used < 0) {
                $this->credit_used = 0;
            }
            $this->available_credit = $this->getAvailableAmount();
        } else {
            // Depósito a tarjeta de débito aumenta el saldo
            $this->current_balance += $amount;
        }
        $this->save();
    }

    /**
     * Remove a charge (reversar un gasto)
     */
    public function removeCharge(float $amount): void
    {
        if ($this->isCreditCard()) {
            $this->credit_used -= $amount;
            if ($this->credit_used < 0) {
                $this->credit_used = 0;
            }
            $this->available_credit = $this->getAvailableAmount();
        } else {
            $this->current_balance += $amount;
        }
        $this->save();
    }

    /**
     * Remove a payment (reversar un ingreso)
     */
    public function removePayment(float $amount): void
    {
        if ($this->isCreditCard()) {
            $this->credit_used += $amount;
            $this->available_credit = $this->getAvailableAmount();
        } else {
            $this->current_balance -= $amount;
        }
        $this->save();
    }
}
