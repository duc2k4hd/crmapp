<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'code', 'customer_id', 'contact_id', 'lead_id', 'order_id', 'care_type',
    'stage', 'objective', 'summary', 'outcome', 'next_care_date',
    'owner_id', 'assigned_to', 'status', 'trigger_event_key', 'version',
])]
class CareCard extends Model
{
    protected function casts(): array
    {
        return [
            'next_care_date' => 'date',
            'version' => 'integer',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function consultations(): HasMany
    {
        return $this->hasMany(ConsultationCard::class);
    }
}
