<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'promotion_id', 'product_id', 'category_id', 'min_qty', 'min_order_amount',
    'discount_type', 'discount_value', 'gift_product_id', 'gift_qty',
])]
class PromotionRule extends Model
{
    protected function casts(): array
    {
        return [
            'min_qty' => 'decimal:4',
            'min_order_amount' => 'decimal:2',
            'discount_value' => 'decimal:4',
            'gift_qty' => 'decimal:4',
        ];
    }

    public function promotion(): BelongsTo
    {
        return $this->belongsTo(Promotion::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function giftProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'gift_product_id');
    }
}
