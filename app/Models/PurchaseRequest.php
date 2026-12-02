<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'code', 'request_date', 'needed_date', 'expected_arrival_date', 'order_id',
    'owner_id', 'created_by', 'approved_by', 'approved_at', 'status', 'notes', 'version',
])]
class PurchaseRequest extends Model
{
    protected function casts(): array
    {
        return [
            'request_date' => 'date',
            'needed_date' => 'date',
            'expected_arrival_date' => 'date',
            'approved_at' => 'datetime',
            'version' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(PurchaseRequestLine::class);
    }
}
