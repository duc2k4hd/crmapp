<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'receivable_id', 'adjustment_type', 'source_type', 'source_id',
    'amount', 'reason', 'approved_by', 'adjusted_at',
])]
class ReceivableAdjustment extends Model
{
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'adjusted_at' => 'datetime',
        ];
    }

    public function receivable(): BelongsTo
    {
        return $this->belongsTo(Receivable::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
