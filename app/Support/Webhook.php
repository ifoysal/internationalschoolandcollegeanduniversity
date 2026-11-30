<?php

namespace App\Support;

use App\Models\WebhookEndpoint;
use App\Models\WebhookEvent;

class Webhook
{
    /**
     * Queue webhook_events rows for every active endpoint of the
     * institution subscribed to $event (null/empty events = all).
     */
    public static function dispatch(string $institutionId, string $event, array $payload): int
    {
        $endpoints = WebhookEndpoint::where('institution_id', $institutionId)
            ->where('is_active', true)
            ->get()
            ->filter(function ($endpoint) use ($event) {
                $events = $endpoint->events;

                return empty($events) || in_array($event, $events, true);
            });

        foreach ($endpoints as $endpoint) {
            WebhookEvent::create([
                'webhook_endpoint_id' => $endpoint->id,
                'event' => $event,
                'payload' => $payload,
                'status' => 'pending',
            ]);
            $endpoint->update(['last_triggered_at' => now()]);
        }

        return $endpoints->count();
    }
}
