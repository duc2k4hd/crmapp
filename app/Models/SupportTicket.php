<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'code', 'customer_id', 'contact_id', 'order_id', 'product_id', 'serial_number',
    'ticket_type', 'subject', 'description', 'priority', 'owner_id', 'assigned_to',
    'first_response_due_at', 'first_responded_at', 'resolution_due_at',
    'resolved_at', 'closed_at', 'reopen_count', 'satisfaction_score',
    'status', 'resolution_summary', 'version',
])]
class SupportTicket extends Model
{
    protected function casts(): array
    {
        return [
            'first_response_due_at' => 'datetime',
            'first_responded_at' => 'datetime',
            'resolution_due_at' => 'datetime',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
            'reopen_count' => 'integer',
            'satisfaction_score' => 'integer',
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

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(TicketMessage::class, 'ticket_id')->orderBy('id');
    }

    public function isFirstResponseSlaMet(): ?bool
    {
        if ($this->first_responded_at === null || $this->first_response_due_at === null) {
            return null;
        }

        return $this->first_responded_at->lte($this->first_response_due_at);
    }
}
