<?php

namespace App\Domains\Integration\Services;

use App\Models\WebhookDelivery;
use App\Models\WebhookEndpoint;

class WebhookDispatcherService
{
    /**
     * Queue/record HMAC-SHA256 signed webhook deliveries for all active endpoints subscribed to $eventName.
     *
     * @param  array<string, mixed>  $payload
     * @return list<WebhookDelivery>
     */
    public function enqueue(string $eventName, array $payload, string $eventNonce): array
    {
        $endpoints = WebhookEndpoint::query()->where('is_active', true)->get();
        $deliveries = [];

        foreach ($endpoints as $ep) {
            $events = $ep->subscribed_events ?? [];
            if (! in_array('*', $events, true) && ! in_array($eventName, $events, true)) {
                continue;
            }

            $idemKey = "wh-{$ep->id}-{$eventName}-{$eventNonce}";
            $existing = WebhookDelivery::query()->where('idempotency_key', $idemKey)->first();
            if ($existing !== null) {
                $deliveries[] = $existing;

                continue;
            }

            $jsonPayload = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';
            $signature = hash_hmac('sha256', $jsonPayload, (string) $ep->secret_encrypted);

            $deliveries[] = WebhookDelivery::query()->create([
                'webhook_endpoint_id' => $ep->id,
                'event_name' => $eventName,
                'idempotency_key' => $idemKey,
                'payload_json' => $payload,
                'signature_hmac' => $signature,
                'status' => 'pending',
                'attempts' => 0,
            ]);
        }

        return $deliveries;
    }

    public function verifySignature(string $rawPayload, string $secret, string $providedSignature): bool
    {
        $expected = hash_hmac('sha256', $rawPayload, $secret);

        return hash_equals($expected, $providedSignature);
    }
}
