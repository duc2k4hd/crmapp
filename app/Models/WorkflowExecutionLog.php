<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'workflow_rule_id', 'entity_type', 'entity_id', 'trigger_event',
    'idempotency_key', 'status', 'result_json', 'executed_at',
])]
class WorkflowExecutionLog extends Model
{
    protected function casts(): array
    {
        return [
            'result_json' => 'array',
            'executed_at' => 'datetime',
        ];
    }

    public function rule(): BelongsTo
    {
        return $this->belongsTo(WorkflowRule::class, 'workflow_rule_id');
    }
}
