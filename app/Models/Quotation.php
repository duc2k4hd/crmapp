<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'code', 'current_revision_id', 'revision_number', 'title',
    'customer_id', 'contact_id', 'opportunity_id', 'sales_project_id',
    'owner_id', 'assigned_to', 'created_by', 'updated_by', 'department_id',
    'approved_by', 'approved_at', 'quotation_date', 'valid_until',
    'currency_code', 'exchange_rate', 'price_policy_id', 'tax_inclusive',
    'customer_name_snapshot', 'customer_tax_code_snapshot',
    'billing_address_snapshot', 'shipping_address_snapshot',
    'payment_terms', 'delivery_terms', 'delivery_lead_time', 'warranty_terms',
    'internal_note', 'customer_note', 'lifecycle_status', 'approval_status',
    'calculation_version', 'subtotal', 'line_discount_total',
    'order_discount_type', 'order_discount_value', 'order_discount_total',
    'discount_total', 'pre_tax_total', 'tax_total', 'shipping_fee', 'grand_total',
    'has_below_floor_price', 'sent_at', 'share_token_hash', 'share_expires_at',
    'search_text_ascii', 'version',
])]
class Quotation extends Model
{
    protected function casts(): array
    {
        return [
            'revision_number' => 'integer',
            'quotation_date' => 'date',
            'valid_until' => 'date',
            'approved_at' => 'datetime',
            'sent_at' => 'datetime',
            'share_expires_at' => 'datetime',
            'exchange_rate' => 'decimal:6',
            'tax_inclusive' => 'boolean',
            'has_below_floor_price' => 'boolean',
            'subtotal' => 'decimal:2',
            'line_discount_total' => 'decimal:2',
            'order_discount_value' => 'decimal:4',
            'order_discount_total' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'pre_tax_total' => 'decimal:2',
            'tax_total' => 'decimal:2',
            'shipping_fee' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'version' => 'integer',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function opportunity(): BelongsTo
    {
        return $this->belongsTo(Opportunity::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function currentRevision(): BelongsTo
    {
        return $this->belongsTo(QuotationRevision::class, 'current_revision_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(QuotationRevision::class)->orderByDesc('revision_number');
    }

    public function currentLines(): HasMany
    {
        return $this->hasMany(QuotationLine::class, 'quotation_revision_id', 'current_revision_id')
            ->orderBy('sort_order');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class)->orderByDesc('id');
    }

    public function orderAllocations(): HasMany
    {
        return $this->hasMany(QuotationOrderAllocation::class);
    }
}
