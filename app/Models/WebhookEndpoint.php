<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'target_url', 'secret_encrypted', 'subscribed_events', 'is_active', 'created_by'])]
class WebhookEndpoint extends Model
{
    protected function casts(): array
    {
        return [
            'secret_encrypted' => 'encrypted',
            'subscribed_events' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(WebhookDelivery::class)->orderByDesc('id');
    }
}
