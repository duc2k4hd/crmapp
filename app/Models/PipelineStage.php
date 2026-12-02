<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'pipeline_id', 'name', 'sort_order', 'color', 'default_probability',
    'forecast_category', 'max_days_in_stage', 'required_fields',
    'required_checklist', 'is_active',
])]
class PipelineStage extends Model
{
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'default_probability' => 'decimal:4',
            'max_days_in_stage' => 'integer',
            'required_fields' => 'array',
            'required_checklist' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function pipeline(): BelongsTo
    {
        return $this->belongsTo(SalesPipeline::class, 'pipeline_id');
    }

    public function opportunities(): HasMany
    {
        return $this->hasMany(Opportunity::class, 'stage_id');
    }
}
