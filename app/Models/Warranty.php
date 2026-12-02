<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'code', 'customer_id', 'order_id', 'order_line_id', 'delivery_id', 'product_id',
    'serial_number', 'purchase_date', 'delivery_date', 'activated_at',
    'warranty_months', 'expires_at', 'policy_notes', 'status', 'version',
])]
class Warranty extends Model
{
    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'delivery_date' => 'date',
            'activated_at' => 'datetime',
            'expires_at' => 'date',
            'warranty_months' => 'integer',
            'version' => 'integer',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function claims(): HasMany
    {
        return $this->hasMany(WarrantyClaim::class)->orderByDesc('id');
    }
}
