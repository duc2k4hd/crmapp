<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'quotation_id', 'revision_number', 'reason', 'calculation_version',
    'tax_inclusive', 'subtotal', 'discount_total', 'pre_tax_total',
    'tax_total', 'shipping_fee', 'grand_total', 'snapshot_json',
    'created_by', 'created_at',
])]
class QuotationRevision extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'revision_number' => 'integer',
            'tax_inclusive' => 'boolean',
            'subtotal' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'pre_tax_total' => 'decimal:2',
            'tax_total' => 'decimal:2',
            'shipping_fee' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'snapshot_json' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(QuotationLine::class)->orderBy('sort_order');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
