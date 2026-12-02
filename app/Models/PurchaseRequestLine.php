<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'purchase_request_id', 'order_id', 'order_line_id', 'product_id',
    'product_name_snapshot', 'requested_qty', 'purchased_qty', 'received_qty', 'estimated_unit_cost',
])]
class PurchaseRequestLine extends Model
{
    protected function casts(): array
    {
        return [
            'requested_qty' => 'decimal:4',
            'purchased_qty' => 'decimal:4',
            'received_qty' => 'decimal:4',
            'estimated_unit_cost' => 'decimal:2',
        ];
    }

    public function purchaseRequest(): BelongsTo
    {
        return $this->belongsTo(PurchaseRequest::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function orderLine(): BelongsTo
    {
        return $this->belongsTo(OrderLine::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
