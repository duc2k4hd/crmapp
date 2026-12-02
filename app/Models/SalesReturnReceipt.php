<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'sales_return_id', 'good_warehouse_id', 'quarantine_warehouse_id',
    'inspected_by', 'inspected_at', 'passed_qty', 'damaged_qty', 'note',
])]
class SalesReturnReceipt extends Model
{
    protected function casts(): array
    {
        return [
            'inspected_at' => 'datetime',
            'passed_qty' => 'decimal:4',
            'damaged_qty' => 'decimal:4',
        ];
    }

    public function salesReturn(): BelongsTo
    {
        return $this->belongsTo(SalesReturn::class);
    }

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspected_by');
    }
}
