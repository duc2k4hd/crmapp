<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'invoice_id', 'order_id', 'order_line_id', 'invoiced_qty', 'invoiced_amount', 'status',
])]
class InvoiceOrderAllocation extends Model
{
    protected function casts(): array
    {
        return [
            'invoiced_qty' => 'decimal:4',
            'invoiced_amount' => 'decimal:2',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
