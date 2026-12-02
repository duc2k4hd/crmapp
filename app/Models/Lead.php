<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'code', 'salutation', 'full_name', 'job_title', 'company_name', 'entity_type',
    'phone', 'normalized_phone', 'secondary_phone', 'email', 'normalized_email',
    'website', 'address', 'industry', 'company_size', 'need', 'interested_products',
    'expected_budget', 'source_id', 'source_lead_pool_id', 'referrer_name',
    'owner_id', 'assigned_to', 'created_by', 'updated_by', 'department_id',
    'rating', 'score', 'score_breakdown', 'status', 'last_care_at', 'next_care_at',
    'unqualified_reason', 'converted_at', 'notes', 'search_text_ascii', 'version',
])]
class Lead extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'expected_budget' => 'decimal:2',
            'score' => 'integer',
            'score_breakdown' => 'array',
            'last_care_at' => 'datetime',
            'next_care_at' => 'datetime',
            'converted_at' => 'datetime',
            'version' => 'integer',
        ];
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(LeadSource::class, 'source_id');
    }

    public function sourceLeadPool(): BelongsTo
    {
        return $this->belongsTo(LeadPool::class, 'source_lead_pool_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function conversion(): HasOne
    {
        return $this->hasOne(LeadConversion::class);
    }

    public function tags(): MorphToMany
    {
        return $this->morphToMany(Tag::class, 'taggable');
    }

    public function noteEntries(): MorphMany
    {
        return $this->morphMany(Note::class, 'notable')->orderByDesc('created_at');
    }
}
