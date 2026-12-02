<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'code', 'invoice_number', 'invoice_series', 'invoice_date', 'customer_id',
    'tax_code_snapshot', 'legal_name_snapshot', 'billing_address_snapshot',
    'recipient_email', 'invoice_kind', 'issuing_source', 'lookup_code',
    'external_id', 'currency_code', 'subtotal', 'tax_total', 'grand_total',
    'status', 'requested_by', 'issued_by', 'issued_at', 'notes', 'version',
])]
class Invoice extends Model
{
    protected function casts(): array
    {
        return [
            'invoice_date' => 'date',
            'issued_at' => 'datetime',
            'subtotal' => 'decimal:2',
            'tax_total' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'version' => 'integer',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function orderAllocations(): HasMany
    {
        return $this->hasMany(InvoiceOrderAllocation::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }
}
