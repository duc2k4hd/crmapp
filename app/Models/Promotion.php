<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'code', 'name', 'promo_type', 'valid_from', 'valid_to', 'is_stackable',
    'priority', 'max_discount_amount', 'usage_limit', 'used_count',
    'customer_scope', 'customer_scope_id', 'status', 'created_by', 'version',
])]
class Promotion extends Model
{
    protected function casts(): array
    {
        return [
            'valid_from' => 'date',
            'valid_to' => 'date',
            'is_stackable' => 'boolean',
            'priority' => 'integer',
            'max_discount_amount' => 'decimal:2',
            'usage_limit' => 'integer',
            'used_count' => 'integer',
            'version' => 'integer',
        ];
    }

    public function rules(): HasMany
    {
        return $this->hasMany(PromotionRule::class);
    }
}
