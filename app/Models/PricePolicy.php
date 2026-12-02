<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'code', 'name', 'policy_type', 'priority', 'valid_from', 'valid_to',
    'currency_code', 'target_scope', 'target_id', 'is_stackable',
    'status', 'created_by', 'updated_by', 'version',
])]
class PricePolicy extends Model
{
    protected function casts(): array
    {
        return [
            'priority' => 'integer',
            'valid_from' => 'date',
            'valid_to' => 'date',
            'is_stackable' => 'boolean',
            'version' => 'integer',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(PricePolicyItem::class);
    }
}
