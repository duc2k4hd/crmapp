<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'order_id', 'request_id', 'customer_id', 'entry_no', 'recognition_date',
    'policy_basis', 'recognized_amount', 'approved_by', 'approved_at',
    'idempotency_key', 'status', 'note',
])]
class SalesRecognitionEntry extends Model
{
    protected function casts(): array
    {
        return [
            'recognition_date' => 'date',
            'approved_at' => 'datetime',
            'recognized_amount' => 'decimal:2',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(SalesRecognitionRequest::class, 'request_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(SalesRecognitionAllocation::class, 'entry_id');
    }

    public function reversals(): HasMany
    {
        return $this->hasMany(SalesRecognitionReversal::class, 'original_entry_id');
    }
}
