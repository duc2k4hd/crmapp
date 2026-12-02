<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'order_id', 'requested_by', 'requested_at', 'proposed_amount',
    'policy_basis', 'allocations_json', 'status', 'rejected_by',
    'rejected_at', 'reject_reason', 'note',
])]
class SalesRecognitionRequest extends Model
{
    protected function casts(): array
    {
        return [
            'requested_at' => 'datetime',
            'rejected_at' => 'datetime',
            'proposed_amount' => 'decimal:2',
            'allocations_json' => 'array',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function rejecter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }
}
