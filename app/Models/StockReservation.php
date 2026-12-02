<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'warehouse_id', 'product_id', 'order_id', 'order_line_id',
    'reserved_qty', 'fulfilled_qty', 'status', 'reserved_by', 'released_at',
])]
class StockReservation extends Model
{
    protected function casts(): array
    {
        return [
            'reserved_qty' => 'decimal:4',
            'fulfilled_qty' => 'decimal:4',
            'released_at' => 'datetime',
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

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function orderLine(): BelongsTo
    {
        return $this->belongsTo(OrderLine::class);
    }

    public function remainingReserved(): string
    {
        $rem = bcsub((string) $this->reserved_qty, (string) $this->fulfilled_qty, 4);

        return bccomp($rem, '0', 4) > 0 ? $rem : '0.0000';
    }
}
