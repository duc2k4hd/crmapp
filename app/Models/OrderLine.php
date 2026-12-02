<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'order_id', 'quotation_line_id', 'sort_order', 'product_id',
    'product_sku_snapshot', 'product_name_snapshot', 'unit_id', 'unit_name_snapshot',
    'ordered_qty', 'reserved_qty', 'delivered_qty', 'returned_qty',
    'cancelled_qty', 'invoiced_qty', 'unit_price', 'discount_type',
    'discount_value', 'line_discount_amount', 'allocated_order_discount',
    'tax_type', 'tax_rate', 'pre_tax_amount', 'tax_amount', 'line_total',
    'is_gift', 'below_floor_price', 'is_sales_recognized', 'fulfillment_status', 'note',
])]
class OrderLine extends Model
{
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'ordered_qty' => 'decimal:4',
            'reserved_qty' => 'decimal:4',
            'delivered_qty' => 'decimal:4',
            'returned_qty' => 'decimal:4',
            'cancelled_qty' => 'decimal:4',
            'invoiced_qty' => 'decimal:4',
            'unit_price' => 'decimal:2',
            'discount_value' => 'decimal:4',
            'line_discount_amount' => 'decimal:2',
            'allocated_order_discount' => 'decimal:2',
            'tax_rate' => 'decimal:4',
            'pre_tax_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'line_total' => 'decimal:2',
            'is_gift' => 'boolean',
            'below_floor_price' => 'boolean',
            'is_sales_recognized' => 'boolean',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function quotationLine(): BelongsTo
    {
        return $this->belongsTo(QuotationLine::class);
    }

    public function remainingToDeliver(): string
    {
        return bcsub(bcsub((string) $this->ordered_qty, (string) $this->delivered_qty, 4), (string) $this->cancelled_qty, 4);
    }
}
