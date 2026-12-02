<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'code', 'name', 'module', 'condition_min_amount', 'steps_json', 'is_active', 'created_by',
])]
class ApprovalWorkflow extends Model
{
    protected function casts(): array
    {
        return [
            'condition_min_amount' => 'decimal:2',
            'steps_json' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function requests(): HasMany
    {
        return $this->hasMany(ApprovalRequest::class, 'workflow_id')->orderByDesc('id');
    }
}
