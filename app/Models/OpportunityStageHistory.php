<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'opportunity_id', 'from_stage_id', 'to_stage_id', 'from_status', 'to_status',
    'changed_by', 'changed_at', 'duration_seconds_in_previous_stage',
    'value_at_change', 'reason',
])]
class OpportunityStageHistory extends Model
{
    protected function casts(): array
    {
        return [
            'changed_at' => 'datetime',
            'duration_seconds_in_previous_stage' => 'integer',
            'value_at_change' => 'decimal:2',
        ];
    }

    public function opportunity(): BelongsTo
    {
        return $this->belongsTo(Opportunity::class);
    }

    public function fromStage(): BelongsTo
    {
        return $this->belongsTo(PipelineStage::class, 'from_stage_id');
    }

    public function toStage(): BelongsTo
    {
        return $this->belongsTo(PipelineStage::class, 'to_stage_id');
    }

    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
