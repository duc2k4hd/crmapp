<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'quotation_id', 'quotation_revision_id', 'sort_order', 'product_id',
    'product_code_snapshot', 'product_sku_snapshot', 'product_name_snapshot',
    'model_snapshot', 'brand_snapshot', 'description', 'unit_id', 'unit_name_snapshot',
    'quantity', 'unit_price', 'reference_cost_price', 'floor_price_snapshot',
    'applied_policy_id', 'applied_policy_version', 'discount_type', 'discount_value',
    'line_gross', 'line_discount', 'allocated_order_discount', 'line_pre_tax',
    'tax_type', 'tax_rate', 'line_tax', 'line_total', 'is_gift',
    'below_floor_price', 'is_sales_recognized', 'delivery_time', 'warranty_months', 'note',
])]
class QuotationLine extends Model
{
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'quantity' => 'decimal:4',
            'unit_price' => 'decimal:2',
            'reference_cost_price' => 'decimal:2',
            'floor_price_snapshot' => 'decimal:2',
            'discount_value' => 'decimal:4',
            'line_gross' => 'decimal:2',
            'line_discount' => 'decimal:2',
            'allocated_order_discount' => 'decimal:2',
            'line_pre_tax' => 'decimal:2',
            'tax_rate' => 'decimal:4',
            'line_tax' => 'decimal:2',
            'line_total' => 'decimal:2',
            'is_gift' => 'boolean',
            'below_floor_price' => 'boolean',
            'is_sales_recognized' => 'boolean',
            'warranty_months' => 'integer',
        ];
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    public function revision(): BelongsTo
    {
        return $this->belongsTo(QuotationRevision::class, 'quotation_revision_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function orderAllocations(): HasMany
    {
        return $this->hasMany(QuotationOrderAllocation::class);
    }

    public function activeAllocatedQty(): string
    {
        $sum = $this->orderAllocations()->where('status', 'active')->sum('allocated_qty');

        return number_format((float) $sum, 4, '.', '');
    }

    public function remainingQtyToConvert(): string
    {
        $remaining = bcsub((string) $this->quantity, $this->activeAllocatedQty(), 4);

        return bccomp($remaining, '0', 4) > 0 ? $remaining : '0.0000';
    }
}
