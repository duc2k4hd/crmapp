<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

#[Fillable([
    'code', 'full_name', 'company_name', 'phone', 'normalized_phone',
    'email', 'normalized_email', 'need_description', 'interested_products',
    'source_id', 'source_channel', 'campaign_name', 'received_at',
    'owner_id', 'assigned_to', 'created_by', 'updated_by', 'department_id',
    'priority', 'status', 'notes', 'source_payload', 'idempotency_key',
    'converted_to_type', 'converted_to_id', 'cancel_reason', 'search_text_ascii', 'version',
])]
class LeadPool extends Model
{
    protected function casts(): array
    {
        return [
            'received_at' => 'datetime',
            'source_payload' => 'array',
            'version' => 'integer',
        ];
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(LeadSource::class, 'source_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function convertedTarget(): MorphTo
    {
        return $this->morphTo('converted_to');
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
