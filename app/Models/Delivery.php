<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'code', 'order_id', 'customer_id', 'warehouse_id', 'shipping_address_snapshot',
    'receiver_name', 'receiver_phone', 'expected_delivery_date', 'issued_at',
    'delivered_at', 'carrier_name', 'tracking_number', 'shipping_fee', 'status',
    'handled_by', 'created_by', 'updated_by', 'notes', 'version',
])]
class Delivery extends Model
{
    protected function casts(): array
    {
        return [
            'expected_delivery_date' => 'date',
            'issued_at' => 'datetime',
            'delivered_at' => 'datetime',
            'shipping_fee' => 'decimal:2',
            'version' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(DeliveryLine::class);
    }
}
