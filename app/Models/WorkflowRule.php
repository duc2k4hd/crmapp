<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'code', 'name', 'module', 'trigger_event', 'conditions_json',
    'actions_json', 'is_active', 'priority', 'created_by', 'version',
])]
class WorkflowRule extends Model
{
    protected function casts(): array
    {
        return [
            'conditions_json' => 'array',
            'actions_json' => 'array',
            'is_active' => 'boolean',
            'priority' => 'integer',
            'version' => 'integer',
        ];
    }

    public function executionLogs(): HasMany
    {
        return $this->hasMany(WorkflowExecutionLog::class)->orderByDesc('id');
    }
}
