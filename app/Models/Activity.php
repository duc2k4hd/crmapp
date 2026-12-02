<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'type', 'title', 'description', 'outcome', 'next_action', 'priority', 'status',
    'planned_date', 'due_date', 'started_at', 'ended_at', 'completed_at',
    'duration_seconds', 'call_direction', 'phone_number',
    'owner_id', 'assigned_to', 'created_by', 'updated_by', 'department_id', 'version',
])]
class Activity extends Model
{
    protected function casts(): array
    {
        return [
            'planned_date' => 'date',
            'due_date' => 'datetime',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'completed_at' => 'datetime',
            'duration_seconds' => 'integer',
            'version' => 'integer',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function relations(): HasMany
    {
        return $this->hasMany(ActivityRelation::class);
    }

    public function reminders(): HasMany
    {
        return $this->hasMany(ActivityReminder::class);
    }

    public function isOverdue(): bool
    {
        return ! in_array($this->status, ['completed', 'cancelled'], true)
            && $this->due_date !== null
            && $this->due_date->isPast();
    }
}
