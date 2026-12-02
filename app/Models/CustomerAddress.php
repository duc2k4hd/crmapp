<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'customer_id', 'address_type', 'label', 'address_line',
    'ward', 'district', 'province', 'country', 'postal_code',
    'geo_version', 'is_default', 'is_historical',
])]
class CustomerAddress extends Model
{
    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'is_historical' => 'boolean',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function fullAddress(): string
    {
        return implode(', ', array_filter([
            $this->address_line,
            $this->ward,
            $this->district,
            $this->province,
            $this->country,
        ]));
    }
}
