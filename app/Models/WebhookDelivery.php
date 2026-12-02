<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'webhook_endpoint_id', 'event_name', 'idempotency_key', 'payload_json',
    'signature_hmac', 'response_status', 'status', 'attempts', 'delivered_at',
])]
class WebhookDelivery extends Model
{
    protected function casts(): array
    {
        return [
            'payload_json' => 'array',
            'delivered_at' => 'datetime',
        ];
    }

    public function endpoint(): BelongsTo
    {
        return $this->belongsTo(WebhookEndpoint::class, 'webhook_endpoint_id');
    }
}
