<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'code', 'customer_po', 'title', 'customer_id', 'contact_id',
    'quotation_id', 'quotation_revision_id', 'opportunity_id', 'contract_id',
    'sales_project_id', 'owner_id', 'assigned_to', 'created_by', 'updated_by',
    'department_id', 'approved_by', 'approved_at', 'order_date', 'confirmed_at',
    'expected_delivery_date', 'payment_due_date', 'currency_code', 'exchange_rate',
    'tax_inclusive', 'customer_name_snapshot', 'customer_tax_code_snapshot',
    'billing_address_snapshot', 'shipping_address_snapshot',
    'receiver_name', 'receiver_phone', 'payment_terms', 'delivery_terms',
    'shipping_method', 'internal_note', 'customer_note',
    'order_status', 'approval_status', 'sales_status', 'delivery_status',
    'invoice_status', 'payment_status', 'return_status',
    'calculation_version', 'total_quantity', 'subtotal', 'line_discount_total',
    'order_discount_type', 'order_discount_value', 'order_discount_total',
    'discount_total', 'pre_tax_total', 'tax_total', 'shipping_fee',
    'grand_total', 'paid_amount', 'remaining_amount',
    'has_below_floor_price', 'cancel_reason', 'cancelled_at',
    'search_text_ascii', 'version',
])]
class Order extends Model
{
    protected function casts(): array
    {
        return [
            'order_date' => 'date',
            'confirmed_at' => 'datetime',
            'expected_delivery_date' => 'date',
            'payment_due_date' => 'date',
            'approved_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'exchange_rate' => 'decimal:6',
            'tax_inclusive' => 'boolean',
            'has_below_floor_price' => 'boolean',
            'total_quantity' => 'decimal:4',
            'subtotal' => 'decimal:2',
            'line_discount_total' => 'decimal:2',
            'order_discount_value' => 'decimal:4',
            'order_discount_total' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'pre_tax_total' => 'decimal:2',
            'tax_total' => 'decimal:2',
            'shipping_fee' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'remaining_amount' => 'decimal:2',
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

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    public function opportunity(): BelongsTo
    {
        return $this->belongsTo(Opportunity::class);
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(OrderLine::class)->orderBy('sort_order');
    }

    public function quotationAllocations(): HasMany
    {
        return $this->hasMany(QuotationOrderAllocation::class);
    }

    public function contracts(): BelongsToMany
    {
        return $this->belongsToMany(Contract::class, 'contract_orders')
            ->withPivot(['linked_by'])
            ->withTimestamps();
    }

    public function salesRecognitionRequests(): HasMany
    {
        return $this->hasMany(SalesRecognitionRequest::class)->orderByDesc('id');
    }

    public function salesRecognitionEntries(): HasMany
    {
        return $this->hasMany(SalesRecognitionEntry::class)->orderByDesc('id');
    }

    public function salesRecognitionReversals(): HasMany
    {
        return $this->hasMany(SalesRecognitionReversal::class)->orderByDesc('id');
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(Delivery::class)->orderByDesc('id');
    }

    public function stockReservations(): HasMany
    {
        return $this->hasMany(StockReservation::class)->orderByDesc('id');
    }

    public function purchaseRequests(): HasMany
    {
        return $this->hasMany(PurchaseRequest::class)->orderByDesc('id');
    }

    public function salesReturns(): HasMany
    {
        return $this->hasMany(SalesReturn::class)->orderByDesc('id');
    }

    public function isEditable(): bool
    {
        return $this->order_status === 'draft'
            && ! in_array($this->sales_status, ['requested', 'recorded'], true);
    }
}
