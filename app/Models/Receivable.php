<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable([
    'code', 'customer_id', 'source_type', 'source_id', 'issue_date', 'due_date',
    'original_amount', 'increase_adjusted_amount', 'decrease_adjusted_amount',
    'allocated_paid_amount', 'remaining_balance', 'currency_code', 'status', 'version',
])]
class Receivable extends Model
{
    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'due_date' => 'date',
            'original_amount' => 'decimal:2',
            'increase_adjusted_amount' => 'decimal:2',
            'decrease_adjusted_amount' => 'decimal:2',
            'allocated_paid_amount' => 'decimal:2',
            'remaining_balance' => 'decimal:2',
            'version' => 'integer',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(ReceivableAdjustment::class)->orderByDesc('id');
    }

    public function paymentAllocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    public function isOverdue(?string $referenceDate = null): bool
    {
        if ($this->due_date === null || bccomp((string) $this->remaining_balance, '0', 2) <= 0) {
            return false;
        }

        $ref = $referenceDate ?: now(config('crm.business_timezone'))->toDateString();

        return $this->due_date->toDateString() < $ref;
    }
}
