<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'campaign_id', 'order_id', 'attribution_weight', 'attributed_sales_amount', 'created_by',
])]
class CampaignAttribution extends Model
{
    protected function casts(): array
    {
        return [
            'attribution_weight' => 'decimal:4',
            'attributed_sales_amount' => 'decimal:2',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
