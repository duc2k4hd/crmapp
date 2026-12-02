<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'sales_return_id', 'order_line_id', 'product_id', 'product_sku_snapshot',
    'product_name_snapshot', 'return_qty', 'passed_qty', 'damaged_qty',
    'unit_price_snapshot', 'tax_rate_snapshot',
    'return_pre_tax_amount', 'return_tax_amount', 'return_total_amount', 'item_condition',
])]
class SalesReturnLine extends Model
{
    protected function casts(): array
    {
        return [
            'return_qty' => 'decimal:4',
            'passed_qty' => 'decimal:4',
            'damaged_qty' => 'decimal:4',
            'unit_price_snapshot' => 'decimal:2',
            'tax_rate_snapshot' => 'decimal:4',
            'return_pre_tax_amount' => 'decimal:2',
            'return_tax_amount' => 'decimal:2',
            'return_total_amount' => 'decimal:2',
        ];
    }

    public function salesReturn(): BelongsTo
    {
        return $this->belongsTo(SalesReturn::class);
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
