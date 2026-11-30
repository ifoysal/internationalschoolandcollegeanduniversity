<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use App\Models\WebhookEndpoint;
use App\Models\WebhookEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminWebhooksTest extends TestCase
{
    use RefreshDatabase;

    private Institution $institution;

    protected function setUp(): void
    {
        parent::setUp();
        $this->institution = Institution::create(['name_en' => 'I', 'status' => 'active']);
    }

    private function admin(): User
    {
        $role = Role::create(['institution_id' => null, 'key' => 't_'.uniqid(), 'name' => 'T', 'is_system' => false]);
        $perm = Permission::firstOrCreate(['key' => 'integrations.manage'], ['module' => 'system', 'description' => 'i']);
        $role->permissions()->attach($perm->id);
        $user = User::factory()->create([
            'institution_id' => $this->institution->id,
            'password' => Hash::make('x'), 'must_change_password' => false,
        ]);
        UserRole::create(['user_id' => $user->id, 'role_id' => $role->id, 'starts_on' => now()->subDay()->toDateString()]);

        return $user;
    }

    public function test_create_endpoint_auto_generates_secret_and_is_encrypted(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/webhooks', [
            'url' => 'https://hooks.example.com/x',
            'events' => ['event.published'],
            'is_active' => '1',
        ])->assertRedirect();

        $ep = WebhookEndpoint::sole();
        $this->assertSame($this->institution->id, $ep->institution_id);
        $this->assertNotEmpty($ep->secret);
        $this->assertSame(32, strlen($ep->secret));
        $this->assertSame(hash('sha256', $ep->secret), $ep->secret_hash);
    }

    public function test_dispatch_signs_payload_when_secret_set(): void
    {
        Http::fake(['*' => Http::response('ok', 200)]);
        $ep = WebhookEndpoint::create([
            'institution_id' => $this->institution->id,
            'url' => 'https://hooks.example.com/x',
            'secret' => 'test-secret-key-123456',
            'events' => [], 'is_active' => true,
        ]);
        $event = WebhookEvent::create([
            'webhook_endpoint_id' => $ep->id, 'event' => 'e', 'payload' => ['a' => 1],
        ]);

        Artisan::call('webhooks:dispatch');

        $this->assertSame('delivered', $event->fresh()->status);
        Http::assertSent(function ($request) {
            $sig = $request->header('X-Webhook-Signature')[0] ?? null;

            return $sig !== null && str_starts_with($sig, 'sha256=');
        });
    }

    public function test_cross_institution_endpoint_not_found(): void
    {
        $admin = $this->admin();
        $other = Institution::create(['name_en' => 'O', 'status' => 'active']);
        $ep = WebhookEndpoint::create([
            'institution_id' => $other->id, 'url' => 'https://x.com',
        ]);

        $this->actingAs($admin)->get("/admin/webhooks/{$ep->id}/edit")->assertNotFound();
        $this->actingAs($admin)->delete("/admin/webhooks/{$ep->id}")->assertNotFound();
    }

    public function test_requires_permission(): void
    {
        $user = User::factory()->create([
            'institution_id' => $this->institution->id,
            'password' => Hash::make('x'), 'must_change_password' => false,
        ]);
        $this->actingAs($user)->get('/admin/webhooks')->assertForbidden();
    }
}
