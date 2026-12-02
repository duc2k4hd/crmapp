<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'original_entry_id', 'order_id', 'customer_id', 'source_type', 'source_id',
    'reversal_date', 'reversal_amount', 'reason', 'created_by', 'idempotency_key',
])]
class SalesRecognitionReversal extends Model
{
    protected function casts(): array
    {
        return [
            'reversal_date' => 'date',
            'reversal_amount' => 'decimal:2',
        ];
    }

    public function originalEntry(): BelongsTo
    {
        return $this->belongsTo(SalesRecognitionEntry::class, 'original_entry_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
