<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'code', 'warranty_id', 'ticket_id', 'received_at', 'issue_description',
    'inspection_result', 'handling_action', 'old_serial_snapshot',
    'replacement_serial_number', 'rejection_reason', 'completed_at', 'status', 'handled_by',
])]
class WarrantyClaim extends Model
{
    protected function casts(): array
    {
        return [
            'received_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function warranty(): BelongsTo
    {
        return $this->belongsTo(Warranty::class);
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}
