<?php

namespace App\Console\Commands;

use App\Models\WebhookEndpoint;
use App\Models\WebhookEvent;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class DispatchWebhooks extends Command
{
    protected $signature = 'webhooks:dispatch';

    protected $description = 'Deliver pending webhook events to subscribed endpoints';

    private const MAX_ATTEMPTS = 5;

    public function handle(): int
    {
        $jobLog = \App\Support\JobRunLogger::begin('webhooks:dispatch', payload: ['pending_limit' => 100]);

        try {
            $this->dispatchPending();
            \App\Support\JobRunLogger::finish($jobLog);
        } catch (\Throwable $e) {
            \App\Support\JobRunLogger::finish($jobLog, false, \Illuminate\Support\Str::limit($e->getMessage(), 1000));
            throw $e;
        }

        return self::SUCCESS;
    }

    private function dispatchPending(): void
    {
        $pending = WebhookEvent::where('status', 'pending')
            ->where('attempts', '<', self::MAX_ATTEMPTS)
            ->with('endpoint')
            ->limit(100)
            ->get();

        foreach ($pending as $event) {
            $endpoint = $event->endpoint;
            if (! $endpoint || ! $endpoint->is_active) {
                $event->update(['status' => 'failed', 'last_error' => 'Endpoint inactive or missing']);
                continue;
            }

            $body = [
                'event' => $event->event,
                'data' => $event->payload,
                'sent_at' => now()->toIso8601String(),
            ];

            $headers = ['X-Webhook-Event' => $event->event];
            if ($endpoint->secret) {
                $headers['X-Webhook-Signature'] = 'sha256='.hash_hmac(
                    'sha256',
                    json_encode($body),
                    $endpoint->secret
                );
            }

            try {
                $response = Http::timeout(10)
                    ->acceptJson()
                    ->withHeaders($headers)
                    ->post($endpoint->url, $body);

                if ($response->successful()) {
                    $event->update(['status' => 'delivered', 'delivered_at' => now(), 'attempts' => $event->attempts + 1]);
                } else {
                    $this->markFailed($event, 'HTTP '.$response->status());
                }
            } catch (\Throwable $e) {
                $this->markFailed($event, \Illuminate\Support\Str::limit($e->getMessage(), 500));
            }
        }
    }

    private function markFailed(WebhookEvent $event, string $error): void
    {
        $attempts = $event->attempts + 1;
        $event->update([
            'attempts' => $attempts,
            'last_error' => $error,
            'status' => $attempts >= self::MAX_ATTEMPTS ? 'failed' : 'pending',
        ]);
    }
}
