<?php

namespace Tests\Feature;

use App\Models\CmsEvent;
use App\Models\Institution;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EventTest extends TestCase
{
    use RefreshDatabase;

    private Institution $institution;

    protected function setUp(): void
    {
        parent::setUp();
        $this->institution = Institution::create(['name_en' => 'Event Inst', 'status' => 'active']);
    }

    private function event(array $extra = []): CmsEvent
    {
        return CmsEvent::create(array_merge([
            'institution_id' => $this->institution->id,
            'title_en' => 'Annual Sports Day', 'event_type' => 'sports',
            'starts_at' => now()->addDays(5), 'status' => 'published',
            'published_at' => now()->subHour(),
        ], $extra));
    }

    public function test_public_events_index_and_show(): void
    {
        $event = $this->event(['venue_en' => 'Main Ground']);

        $this->get('/events')->assertOk()->assertSee('Annual Sports Day');
        $this->get('/events/'.$event->slug)->assertOk()
            ->assertSee('Annual Sports Day')
            ->assertSee('Main Ground')
            ->assertSee('"@type":"Event"', false);
    }

    public function test_draft_event_not_public(): void
    {
        $event = $this->event(['status' => 'draft']);

        $this->get('/events')->assertOk()->assertDontSee('Annual Sports Day');
        $this->get('/events/'.$event->slug)->assertNotFound();
    }

    public function test_expired_event_not_public(): void
    {
        $event = $this->event(['expires_at' => now()->subDay()]);

        $this->get('/events/'.$event->slug)->assertNotFound();
    }

    public function test_admin_can_crud_events(): void
    {
        $admin = $this->userWithPermissions(['website.events.manage']);

        $this->actingAs($admin)->get('/admin/events')->assertOk();
        $this->actingAs($admin)->get('/admin/events/create')->assertOk();

        $this->actingAs($admin)->post('/admin/events', [
            'title_en' => 'Science Fair', 'event_type' => 'academic',
            'status' => 'published', 'published_at' => now()->format('Y-m-d H:i'),
            'starts_at' => now()->addWeek()->format('Y-m-d H:i'),
        ])->assertRedirect(route('admin.events.index'));

        $event = CmsEvent::firstOrFail();
        $this->assertSame('science-fair', $event->slug);

        $this->actingAs($admin)->put('/admin/events/'.$event->id, [
            'title_en' => 'Science Fair 2026', 'status' => 'archived',
        ])->assertRedirect();
        $this->assertSame('archived', $event->fresh()->status);

        $this->actingAs($admin)->delete('/admin/events/'.$event->id)->assertRedirect();
        $this->assertSoftDeleted('cms_events', ['id' => $event->id]);
    }

    public function test_admin_requires_permission(): void
    {
        $user = $this->userWithPermissions([]);

        $this->actingAs($user)->get('/admin/events')->assertForbidden();
    }

    private function userWithPermissions(array $keys): User
    {
        $role = Role::create([
            'institution_id' => null, 'key' => 'evt_'.uniqid(),
            'name' => 'Role', 'is_system' => false,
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
}
