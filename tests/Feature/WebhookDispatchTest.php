<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\WebhookEndpoint;
use App\Models\WebhookEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WebhookDispatchTest extends TestCase
{
    use RefreshDatabase;

    private function endpoint(Institution $inst, array $events = ['event.published']): WebhookEndpoint
    {
        return WebhookEndpoint::create([
            'institution_id' => $inst->id,
            'url' => 'https://hooks.example.com/erp',
            'events' => $events,
            'is_active' => true,
        ]);
    }

    public function test_dispatch_marks_event_delivered_on_success(): void
    {
        Http::fake(['*' => Http::response('ok', 200)]);
        $inst = Institution::create(['name_en' => 'I', 'status' => 'active']);
        $this->endpoint($inst);
        $event = WebhookEvent::create([
            'webhook_endpoint_id' => WebhookEndpoint::sole()->id,
            'event' => 'event.published',
            'payload' => ['event_id' => 'x'],
        ]);

        Artisan::call('webhooks:dispatch');

        $fresh = $event->fresh();
        $this->assertSame('delivered', $fresh->status);
        $this->assertSame(1, $fresh->attempts);
        $this->assertNotNull($fresh->delivered_at);
        Http::assertSent(fn ($r) => $r->hasHeader('X-Webhook-Event', 'event.published'));
    }

    public function test_failed_delivery_retries_then_fails(): void
    {
        Http::fake(['*' => Http::response('err', 500)]);
        $inst = Institution::create(['name_en' => 'I', 'status' => 'active']);
        $ep = $this->endpoint($inst);
        $event = WebhookEvent::create([
            'webhook_endpoint_id' => $ep->id, 'event' => 'e', 'payload' => [],
        ]);

        for ($i = 0; $i < 5; $i++) {
            Artisan::call('webhooks:dispatch');
        }

        $fresh = $event->fresh();
        $this->assertSame('failed', $fresh->status);
        $this->assertSame(5, $fresh->attempts);
        $this->assertNotNull($fresh->last_error);
    }

    public function test_inactive_endpoint_event_fails(): void
    {
        $inst = Institution::create(['name_en' => 'I', 'status' => 'active']);
        $ep = $this->endpoint($inst);
        $ep->update(['is_active' => false]);
        $event = WebhookEvent::create([
            'webhook_endpoint_id' => $ep->id, 'event' => 'e', 'payload' => [],
        ]);

        Artisan::call('webhooks:dispatch');

        $this->assertSame('failed', $event->fresh()->status);
    }

    public function test_dispatch_run_is_logged_to_background_job_logs(): void
    {
        Http::fake(['*' => Http::response('ok', 200)]);
        $inst = Institution::create(['name_en' => 'I', 'status' => 'active']);
        $this->endpoint($inst);
        WebhookEvent::create([
            'webhook_endpoint_id' => WebhookEndpoint::sole()->id,
            'event' => 'e', 'payload' => [],
        ]);

        Artisan::call('webhooks:dispatch');

        $log = \App\Models\BackgroundJobLog::where('job_name', 'webhooks:dispatch')->sole();
        $this->assertSame('completed', $log->status);
        $this->assertNotNull($log->started_at);
        $this->assertNotNull($log->finished_at);
    }
}
