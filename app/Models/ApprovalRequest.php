<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'workflow_id', 'entity_type', 'entity_id', 'current_step', 'total_steps',
    'status', 'requested_by', 'completed_at', 'history_json',
])]
class ApprovalRequest extends Model
{
    protected function casts(): array
    {
        return [
            'current_step' => 'integer',
            'total_steps' => 'integer',
            'completed_at' => 'datetime',
            'history_json' => 'array',
        ];
    }

    public function workflow(): BelongsTo
    {
        return $this->belongsTo(ApprovalWorkflow::class, 'workflow_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }
}
