<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\User;
use App\Models\UserSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SessionEnforcementTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(): User
    {
        $institution = Institution::create(['name_en' => 'Inst', 'status' => 'active']);

        return User::factory()->create([
            'institution_id' => $institution->id,
            'password' => Hash::make('secret-password'),
            'status' => 'active',
        ]);
    }

    private function login(User $user): void
    {
        $this->post('/login', [
            'identifier' => $user->email,
            'password' => 'secret-password',
        ])->assertRedirect();
    }

    public function test_active_session_row_allows_requests(): void
    {
        $user = $this->makeUser();
        $this->login($user);

        $this->get('/dashboard')->assertOk();
    }

    public function test_revoked_session_is_rejected(): void
    {
        $user = $this->makeUser();
        $this->login($user);

        UserSession::where('user_id', $user->id)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);

        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_deleted_session_row_is_rejected(): void
    {
        $user = $this->makeUser();
        $this->login($user);

        UserSession::where('user_id', $user->id)->delete();

        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_password_change_revokes_other_sessions_only(): void
    {
        $user = $this->makeUser();
        $this->login($user);

        $other = UserSession::create([
            'user_id' => $user->id,
            'session_id' => 'other-session-id',
            'login_token' => 'other-token',
            'last_activity_at' => now(),
        ]);

        $this->put('/change-password', [
            'current_password' => 'secret-password',
            'password' => 'new-secret-password',
            'password_confirmation' => 'new-secret-password',
        ])->assertRedirect();

        $this->assertNotNull($other->fresh()->revoked_at);

        $current = UserSession::where('user_id', $user->id)
            ->where('login_token', '!=', 'other-token')
            ->first();
        $this->assertNotNull($current);
        $this->assertNull($current->revoked_at);

        // Current session still works.
        $this->get('/dashboard')->assertOk();
    }

    public function test_session_without_token_is_allowed(): void
    {
        // actingAs sessions carry no login_token and no registry row.
        $user = $this->makeUser();

        $this->actingAs($user)->get('/dashboard')->assertOk();
    }
}
