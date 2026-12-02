<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'price_policy_id', 'product_id', 'category_id', 'unit_id',
    'min_quantity', 'unit_price', 'discount_type', 'discount_value',
])]
class PricePolicyItem extends Model
{
    protected function casts(): array
    {
        return [
            'min_quantity' => 'decimal:4',
            'unit_price' => 'decimal:2',
            'discount_value' => 'decimal:4',
        ];
    }

    public function policy(): BelongsTo
    {
        return $this->belongsTo(PricePolicy::class, 'price_policy_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(ProductUnit::class, 'unit_id');
    }
}
