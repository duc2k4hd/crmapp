<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'movement_no', 'warehouse_id', 'product_id', 'unit_id', 'movement_type',
    'qty_delta', 'balance_after', 'reference_type', 'reference_id', 'note',
    'idempotency_key', 'created_by', 'moved_at',
])]
class StockMovement extends Model
{
    protected function casts(): array
    {
        return [
            'qty_delta' => 'decimal:4',
            'balance_after' => 'decimal:4',
            'moved_at' => 'datetime',
        ];
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
