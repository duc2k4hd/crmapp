<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'code', 'contract_number', 'title', 'contract_type', 'customer_id',
    'representative_contact_id', 'opportunity_id', 'quotation_id',
    'owner_id', 'assigned_to', 'created_by', 'updated_by', 'department_id',
    'approved_by', 'approved_at', 'signed_date', 'effective_date', 'expiry_date',
    'currency_code', 'total_value', 'payment_terms', 'delivery_terms',
    'warranty_terms', 'payment_schedule_json', 'note', 'status',
    'termination_reason', 'search_text_ascii', 'version',
])]
class Contract extends Model
{
    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
            'signed_date' => 'date',
            'effective_date' => 'date',
            'expiry_date' => 'date',
            'total_value' => 'decimal:2',
            'payment_schedule_json' => 'array',
            'version' => 'integer',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function representativeContact(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'representative_contact_id');
    }

    public function opportunity(): BelongsTo
    {
        return $this->belongsTo(Opportunity::class);
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function amendments(): HasMany
    {
        return $this->hasMany(ContractAmendment::class)->orderByDesc('id');
    }

    public function orders(): BelongsToMany
    {
        return $this->belongsToMany(Order::class, 'contract_orders')
            ->withPivot(['linked_by'])
            ->withTimestamps()
            ->orderByDesc('orders.id');
    }
}
