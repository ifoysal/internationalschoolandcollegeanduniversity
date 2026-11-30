<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\SecurityEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SecurityEventsTest extends TestCase
{
    use RefreshDatabase;

    public function test_permission_denial_writes_security_event(): void
    {
        $institution = Institution::create(['name_en' => 'I', 'status' => 'active']);
        $user = User::factory()->create([
            'institution_id' => $institution->id,
            'password' => Hash::make('x'), 'must_change_password' => false,
        ]);

        $this->actingAs($user)->get('/admin/inbox')->assertForbidden();

        $event = SecurityEvent::sole();
        $this->assertSame('permission_denied', $event->event_type);
        $this->assertSame('warning', $event->severity);
        $this->assertSame($user->id, $event->user_id);
        $this->assertSame('messaging.view', $event->meta['permissions'][0]);
    }

    public function test_failed_login_writes_security_event(): void
    {
        $institution = Institution::create(['name_en' => 'I', 'status' => 'active']);
        $user = User::factory()->create([
            'institution_id' => $institution->id,
            'email' => 'fail@example.com',
            'password' => Hash::make('correct-password'),
            'must_change_password' => false,
        ]);

        $this->post('/login', [
            'identifier' => 'fail@example.com',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors();

        $this->assertSame(1, SecurityEvent::where('event_type', 'login_failed')->count());
        $this->assertSame($user->id, SecurityEvent::sole()->user_id);
    }

    public function test_guest_denial_does_not_write_event(): void
    {
        $this->get('/admin/inbox')->assertRedirect();
        $this->assertSame(0, SecurityEvent::count());
    }
}
