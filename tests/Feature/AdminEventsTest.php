<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Institution;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminEventsTest extends TestCase
{
    use RefreshDatabase;

    private Institution $institution;

    protected function setUp(): void
    {
        parent::setUp();
        $this->institution = Institution::create(['name_en' => 'Test Inst', 'status' => 'active']);
    }

    private function userWithPermissions(array $keys): User
    {
        $role = Role::create([
            'institution_id' => null, 'key' => 'test_'.uniqid(),
            'name' => 'Test Role', 'is_system' => false,
        ]);
        foreach ($keys as $key) {
            $permission = Permission::firstOrCreate(
                ['key' => $key],
                ['module' => explode('.', $key)[0], 'description' => $key],
            );
            $role->permissions()->attach($permission->id);
        }
        $user = User::factory()->create([
            'institution_id' => $this->institution->id,
            'password' => Hash::make('secret-password'),
            'must_change_password' => false,
        ]);
        UserRole::create([
            'user_id' => $user->id, 'role_id' => $role->id,
            'starts_on' => now()->subDay()->toDateString(),
        ]);

        return $user;
    }

    private function manager(): User
    {
        return $this->userWithPermissions(['events.view', 'events.manage']);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Annual Sports Day',
            'title_bn' => 'বার্ষিক ক্রীড়া দিবস',
            'venue' => 'Main Ground',
            'audience' => 'all',
            'starts_at' => now()->addWeek()->format('Y-m-d\TH:i'),
            'status' => 'draft',
        ], $overrides);
    }

    public function test_index_requires_permission(): void
    {
        $user = User::factory()->create([
            'institution_id' => $this->institution->id,
            'password' => Hash::make('x'), 'must_change_password' => false,
        ]);
        $this->actingAs($user)->get('/admin/internal-events')->assertForbidden();
    }

    public function test_create_publish_and_register_flow(): void
    {
        $manager = $this->manager();
        $attendee = $this->manager();

        $this->actingAs($manager)->post('/admin/internal-events', $this->payload())
            ->assertRedirect();
        $event = Event::sole();
        $this->assertSame('draft', $event->status);
        $this->assertSame($this->institution->id, $event->institution_id);

        // Cannot register while draft.
        $this->actingAs($manager)->post("/admin/internal-events/{$event->id}/registrations", [
            'user_id' => $attendee->id,
        ])->assertStatus(422);

        $this->actingAs($manager)->post("/admin/internal-events/{$event->id}/publish")->assertRedirect();
        $this->assertSame('published', $event->fresh()->status);

        $this->actingAs($manager)->post("/admin/internal-events/{$event->id}/registrations", [
            'user_id' => $attendee->id,
        ])->assertRedirect();
        $this->assertSame('registered', EventRegistration::sole()->status);
    }

    public function test_capacity_overflow_waitlists(): void
    {
        $manager = $this->manager();
        $a = $this->manager();
        $b = $this->manager();

        $this->actingAs($manager)->post('/admin/internal-events', $this->payload([
            'status' => 'published', 'capacity' => 1,
        ]));
        $event = Event::sole();

        $this->actingAs($manager)->post("/admin/internal-events/{$event->id}/registrations", ['user_id' => $a->id]);
        $this->actingAs($manager)->post("/admin/internal-events/{$event->id}/registrations", ['user_id' => $b->id]);

        $this->assertSame('registered', EventRegistration::where('user_id', $a->id)->sole()->status);
        $this->assertSame('waitlisted', EventRegistration::where('user_id', $b->id)->sole()->status);
    }

    public function test_update_registration_status(): void
    {
        $manager = $this->manager();
        $attendee = $this->manager();

        $this->actingAs($manager)->post('/admin/internal-events', $this->payload(['status' => 'published']));
        $event = Event::sole();
        $this->actingAs($manager)->post("/admin/internal-events/{$event->id}/registrations", ['user_id' => $attendee->id]);
        $reg = EventRegistration::sole();

        $this->actingAs($manager)->put("/admin/internal-events/registrations/{$reg->id}", [
            'status' => 'cancelled',
        ])->assertRedirect();
        $this->assertSame('cancelled', $reg->fresh()->status);
    }

    public function test_delete_blocked_with_registrations(): void
    {
        $manager = $this->manager();
        $attendee = $this->manager();

        $this->actingAs($manager)->post('/admin/internal-events', $this->payload(['status' => 'published']));
        $event = Event::sole();
        $this->actingAs($manager)->post("/admin/internal-events/{$event->id}/registrations", ['user_id' => $attendee->id]);

        $this->actingAs($manager)->delete("/admin/internal-events/{$event->id}")->assertStatus(422);
    }

    public function test_delete_draft_without_registrations(): void
    {
        $manager = $this->manager();
        $this->actingAs($manager)->post('/admin/internal-events', $this->payload());
        $event = Event::sole();

        $this->actingAs($manager)->delete("/admin/internal-events/{$event->id}")->assertRedirect();
        $this->assertSoftDeleted('events', ['id' => $event->id]);
    }

    public function test_cross_institution_event_is_not_found(): void
    {
        $manager = $this->manager();
        $other = Institution::create(['name_en' => 'Other', 'status' => 'active']);
        $foreign = Event::create([
            'institution_id' => $other->id, 'title' => 'X',
            'audience' => 'all', 'starts_at' => now()->addDay(), 'status' => 'published',
        ]);

        $this->actingAs($manager)->get("/admin/internal-events/{$foreign->id}")->assertNotFound();
        $this->actingAs($manager)->post("/admin/internal-events/{$foreign->id}/publish")->assertNotFound();
        $this->actingAs($manager)->delete("/admin/internal-events/{$foreign->id}")->assertNotFound();
    }

    public function test_publish_creates_webhook_events_for_subscribed_endpoints(): void
    {
        $manager = $this->manager();
        $endpoint = \App\Models\WebhookEndpoint::create([
            'institution_id' => $this->institution->id,
            'url' => 'https://hooks.example.com/x',
            'events' => ['event.published'],
            'is_active' => true,
        ]);
        \App\Models\WebhookEndpoint::create([
            'institution_id' => $this->institution->id,
            'url' => 'https://hooks.example.com/y',
            'events' => ['notice.published'], // not subscribed
            'is_active' => true,
        ]);

        $this->actingAs($manager)->post('/admin/internal-events', $this->payload());
        $event = Event::sole();
        $this->actingAs($manager)->post("/admin/internal-events/{$event->id}/publish");

        $this->assertSame(1, \App\Models\WebhookEvent::count());
        $this->assertSame($endpoint->id, \App\Models\WebhookEvent::sole()->webhook_endpoint_id);
    }

    public function test_rejects_foreign_institution_user_registration(): void
    {
        $manager = $this->manager();
        $other = Institution::create(['name_en' => 'Other', 'status' => 'active']);
        $foreign = User::factory()->create([
            'institution_id' => $other->id,
            'password' => Hash::make('x'), 'must_change_password' => false,
        ]);

        $this->actingAs($manager)->post('/admin/internal-events', $this->payload(['status' => 'published']));
        $event = Event::sole();

        $this->actingAs($manager)->post("/admin/internal-events/{$event->id}/registrations", [
            'user_id' => $foreign->id,
        ])->assertStatus(422);
    }
}
