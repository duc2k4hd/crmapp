<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'code', 'name', 'address', 'source_of_truth',
    'allow_negative_stock', 'is_quarantine', 'is_default', 'is_active', 'created_by',
])]
class Warehouse extends Model
{
    protected function casts(): array
    {
        return [
            'allow_negative_stock' => 'boolean',
            'is_quarantine' => 'boolean',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function balances(): HasMany
    {
        return $this->hasMany(StockBalance::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class)->orderByDesc('moved_at')->orderByDesc('id');
    }
}
