<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'code', 'customer_id', 'contact_id', 'lead_id', 'care_card_id',
    'consultation_type', 'subject', 'requirements', 'solution_notes',
    'outcome', 'next_follow_up_at', 'owner_id', 'assigned_to', 'status', 'version',
])]
class ConsultationCard extends Model
{
    protected function casts(): array
    {
        return [
            'next_follow_up_at' => 'datetime',
            'version' => 'integer',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function careCard(): BelongsTo
    {
        return $this->belongsTo(CareCard::class);
    }
}
