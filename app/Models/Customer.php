<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'code', 'name', 'short_name', 'entity_kind', 'customer_type_id', 'customer_group_id',
    'tax_code', 'representative_name', 'phone', 'normalized_phone', 'email', 'normalized_email',
    'website', 'industry', 'company_size', 'source_id', 'source_lead_id',
    'owner_id', 'assigned_to', 'created_by', 'updated_by', 'department_id',
    'approved_by', 'approved_at', 'became_customer_at', 'status', 'rating',
    'credit_limit', 'debt_days', 'payment_terms', 'notes', 'search_text_ascii',
    'merged_into_id', 'version',
])]
class Customer extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'became_customer_at' => 'date',
            'approved_at' => 'datetime',
            'credit_limit' => 'decimal:2',
            'debt_days' => 'integer',
            'version' => 'integer',
        ];
    }

    public function customerType(): BelongsTo
    {
        return $this->belongsTo(CustomerType::class);
    }

    public function customerGroup(): BelongsTo
    {
        return $this->belongsTo(CustomerGroup::class);
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(LeadSource::class, 'source_id');
    }

    public function sourceLead(): BelongsTo
    {
        return $this->belongsTo(Lead::class, 'source_lead_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function mergedInto(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'merged_into_id');
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(CustomerAddress::class);
    }

    public function contacts(): BelongsToMany
    {
        return $this->belongsToMany(Contact::class, 'customer_contacts')
            ->withPivot([
                'is_primary',
                'is_representative',
                'is_invoice_recipient',
                'is_delivery_recipient',
                'employment_status',
                'started_at',
                'ended_at',
            ])
            ->withTimestamps();
    }

    public function tags(): MorphToMany
    {
        return $this->morphToMany(Tag::class, 'taggable');
    }

    public function noteEntries(): MorphMany
    {
        return $this->morphMany(Note::class, 'notable')->orderByDesc('created_at');
    }

    public function opportunities(): HasMany
    {
        return $this->hasMany(Opportunity::class)->orderByDesc('created_at');
    }

    public function quotations(): HasMany
    {
        return $this->hasMany(Quotation::class)->orderByDesc('quotation_date')->orderByDesc('id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class)->orderByDesc('order_date')->orderByDesc('id');
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class)->orderByDesc('id');
    }

    public function receivables(): HasMany
    {
        return $this->hasMany(Receivable::class)->orderByDesc('issue_date')->orderByDesc('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderByDesc('payment_date')->orderByDesc('id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class)->orderByDesc('id');
    }

    public function activities(): MorphToMany
    {
        return $this->morphToMany(Activity::class, 'relatable', 'activity_relations')->orderByDesc('created_at');
    }

    public function initials(): string
    {
        $words = preg_split('/\s+/u', trim($this->name)) ?: [];
        if (count($words) >= 2) {
            $first = mb_substr($words[0], 0, 1);
            $last = mb_substr($words[count($words) - 1], 0, 1);

            return mb_strtoupper($first.$last);
        }

        return mb_strtoupper(mb_substr($this->name, 0, 2));
    }
}
