<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'code', 'name', 'customer_id', 'contact_id', 'source_lead_id', 'sales_project_id',
    'pipeline_id', 'stage_id', 'expected_value', 'official_value', 'value_source',
    'win_probability', 'weighted_value', 'expected_close_date', 'stage_entered_at',
    'closed_at', 'status', 'won_reason', 'lost_reason', 'close_note',
    'budget_amount', 'need_summary', 'interested_products', 'competitors_summary',
    'decision_maker_contact_id', 'owner_id', 'assigned_to', 'created_by',
    'updated_by', 'department_id', 'next_action', 'next_care_date',
    'checklist_progress', 'notes', 'search_text_ascii', 'version',
])]
class Opportunity extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'expected_value' => 'decimal:2',
            'official_value' => 'decimal:2',
            'win_probability' => 'decimal:4',
            'weighted_value' => 'decimal:2',
            'budget_amount' => 'decimal:2',
            'expected_close_date' => 'date',
            'next_care_date' => 'date',
            'stage_entered_at' => 'datetime',
            'closed_at' => 'datetime',
            'checklist_progress' => 'array',
            'version' => 'integer',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function sourceLead(): BelongsTo
    {
        return $this->belongsTo(Lead::class, 'source_lead_id');
    }

    public function pipeline(): BelongsTo
    {
        return $this->belongsTo(SalesPipeline::class, 'pipeline_id');
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(PipelineStage::class, 'stage_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function stageHistories(): HasMany
    {
        return $this->hasMany(OpportunityStageHistory::class)->orderByDesc('changed_at');
    }

    public function quotations(): HasMany
    {
        return $this->hasMany(Quotation::class)->orderByDesc('id');
    }

    public function activities(): MorphToMany
    {
        return $this->morphToMany(Activity::class, 'relatable', 'activity_relations')->orderByDesc('created_at');
    }
}
