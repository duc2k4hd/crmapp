<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'code', 'name', 'campaign_type', 'objective', 'start_date', 'end_date',
    'budget_amount', 'actual_cost', 'attribution_model',
    'owner_id', 'created_by', 'status', 'version',
])]
class Campaign extends Model
{
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'budget_amount' => 'decimal:2',
            'actual_cost' => 'decimal:2',
            'version' => 'integer',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(CampaignMember::class)->orderByDesc('id');
    }

    public function attributions(): HasMany
    {
        return $this->hasMany(CampaignAttribution::class)->orderByDesc('id');
    }
}
