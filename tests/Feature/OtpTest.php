<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use App\Models\UserVerification;
use App\Services\OtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class OtpTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'password' => Hash::make('secret-password'),
            'status' => 'active',
            'email' => 'user@example.test',
        ], $attributes));
    }

    public function test_login_without_otp_signs_in_directly(): void
    {
        $user = $this->makeUser();

        $this->post('/login', [
            'identifier' => 'user@example.test',
            'password' => 'secret-password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_with_otp_enabled_requires_verification(): void
    {
        Notification::fake();
        $user = $this->makeUser(['otp_enabled' => true]);

        $this->post('/login', [
            'identifier' => 'user@example.test',
            'password' => 'secret-password',
        ])->assertRedirect(route('otp.verify'));

        $this->assertGuest();
        $this->assertDatabaseHas('user_verifications', ['user_id' => $user->id, 'channel' => 'email']);
        Notification::assertSentTo($user, \App\Notifications\OtpCodeNotification::class);
    }

    public function test_otp_verify_with_valid_code_completes_login(): void
    {
        $user = $this->makeUser(['otp_enabled' => true]);

        $this->post('/login', [
            'identifier' => 'user@example.test',
            'password' => 'secret-password',
        ]);

        // Re-issue to obtain a known plaintext code (invalidates the login-issued one).
        $code = app(OtpService::class)->issue($user);

        $this->post('/otp/verify', ['code' => $code])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('user_sessions', ['user_id' => $user->id, 'revoked_at' => null]);
    }

    public function test_otp_verify_rejects_wrong_and_expired_codes(): void
    {
        $user = $this->makeUser(['otp_enabled' => true]);

        $this->post('/login', [
            'identifier' => 'user@example.test',
            'password' => 'secret-password',
        ]);

        $this->post('/otp/verify', ['code' => '000000'])
            ->assertSessionHasErrors('code');

        $this->assertGuest();

        // Expired code must fail.
        $service = app(OtpService::class);
        $code = $service->issue($user);
        UserVerification::where('user_id', $user->id)->update(['expires_at' => now()->subMinute()]);

        $this->post('/otp/verify', ['code' => $code])
            ->assertSessionHasErrors('code');

        $this->assertGuest();
    }

    public function test_otp_code_is_single_use(): void
    {
        $user = $this->makeUser(['otp_enabled' => true]);

        $this->post('/login', [
            'identifier' => 'user@example.test',
            'password' => 'secret-password',
        ]);

        $code = app(OtpService::class)->issue($user);

        $this->post('/otp/verify', ['code' => $code])->assertRedirect(route('dashboard'));
        auth()->logout();

        // Re-login requires a fresh code; the consumed one must not work.
        $this->post('/login', [
            'identifier' => 'user@example.test',
            'password' => 'secret-password',
        ]);

        $this->post('/otp/verify', ['code' => $code])
            ->assertSessionHasErrors('code');
    }

    public function test_otp_verify_without_pending_session_redirects_to_login(): void
    {
        $this->get('/otp/verify')->assertRedirect(route('login'));
        $this->post('/otp/verify', ['code' => '123456'])->assertRedirect(route('login'));
    }

    public function test_security_page_requires_password_to_toggle_otp(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)
            ->put('/security', ['otp_enabled' => '1', 'current_password' => 'wrong'])
            ->assertSessionHasErrors('current_password');

        $this->assertFalse((bool) $user->fresh()->otp_enabled);

        $this->actingAs($user)
            ->put('/security', ['otp_enabled' => '1', 'current_password' => 'secret-password'])
            ->assertSessionHas('status');

        $this->assertTrue((bool) $user->fresh()->otp_enabled);
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.otp_enabled', 'subject_id' => $user->id]);
    }

    public function test_otp_cannot_be_enabled_without_email(): void
    {
        $user = $this->makeUser(['email' => null]);

        $this->actingAs($user)
            ->put('/security', ['otp_enabled' => '1', 'current_password' => 'secret-password'])
            ->assertSessionHasErrors('otp_enabled');

        $this->assertFalse((bool) $user->fresh()->otp_enabled);
    }

    public function test_otp_can_be_disabled(): void
    {
        $user = $this->makeUser(['otp_enabled' => true]);

        $this->actingAs($user)
            ->put('/security', ['current_password' => 'secret-password'])
            ->assertSessionHas('status');

        $this->assertFalse((bool) $user->fresh()->otp_enabled);
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.otp_disabled', 'subject_id' => $user->id]);
    }
}
