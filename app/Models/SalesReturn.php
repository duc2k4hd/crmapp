<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'code', 'customer_id', 'order_id', 'return_date', 'reason_type', 'reason_note',
    'handling_method', 'subtotal_return', 'tax_return', 'total_return_amount',
    'sales_reversal_amount', 'status', 'approval_status',
    'warehouse_received_at', 'finance_finalized_at',
    'owner_id', 'created_by', 'approved_by', 'approved_at', 'version',
])]
class SalesReturn extends Model
{
    protected function casts(): array
    {
        return [
            'return_date' => 'date',
            'warehouse_received_at' => 'datetime',
            'finance_finalized_at' => 'datetime',
            'approved_at' => 'datetime',
            'subtotal_return' => 'decimal:2',
            'tax_return' => 'decimal:2',
            'total_return_amount' => 'decimal:2',
            'sales_reversal_amount' => 'decimal:2',
            'version' => 'integer',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(SalesReturnLine::class);
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(SalesReturnReceipt::class)->orderByDesc('id');
    }
}
