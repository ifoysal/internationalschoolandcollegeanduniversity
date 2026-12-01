<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\TotpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class TwoFactorTest extends TestCase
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

    public function test_totp_service_matches_rfc6238_vectors(): void
    {
        $totp = app(TotpService::class);
        // RFC 6238 SHA-1 test secret "12345678901234567890" (base32).
        $secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

        $this->assertSame('287082', $totp->code($secret, 59));
        $this->assertSame('081804', $totp->code($secret, 1111111109));
        $this->assertTrue($totp->verify($secret, '287082', 59));
        $this->assertFalse($totp->verify($secret, '000000', 59));
        $this->assertFalse($totp->verify($secret, '12', 59));
    }

    public function test_enrollment_flow_saves_secret_and_recovery_codes(): void
    {
        $user = $this->makeUser();
        $totp = app(TotpService::class);

        $this->actingAs($user)->post('/security/two-factor')->assertRedirect(route('security.two-factor.setup'));

        $secret = session('auth.2fa_setup_secret');
        $this->assertNotEmpty($secret);

        $this->actingAs($user)->get('/security/two-factor')
            ->assertOk()
            ->assertSee($secret);

        // Wrong code rejected.
        $this->actingAs($user)->post('/security/two-factor/confirm', ['code' => '000000'])
            ->assertSessionHasErrors('code');
        $this->assertNull($user->fresh()->two_factor_secret);

        // Correct code enables.
        $this->actingAs($user)->post('/security/two-factor/confirm', ['code' => $totp->code($secret)])
            ->assertRedirect(route('security.edit'));

        $fresh = $user->fresh();
        $this->assertSame($secret, $fresh->two_factor_secret);
        $this->assertCount(8, $fresh->two_factor_recovery_codes);
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.two_factor_enabled', 'subject_id' => $user->id]);
    }

    public function test_two_factor_login_challenge_and_completion(): void
    {
        $totp = app(TotpService::class);
        $secret = $totp->generateSecret();
        $user = $this->makeUser(['two_factor_secret' => $secret]);

        $this->post('/login', [
            'identifier' => 'user@example.test',
            'password' => 'secret-password',
        ])->assertRedirect(route('two-factor.verify'));

        $this->assertGuest();

        $this->post('/two-factor', ['code' => '000000'])
            ->assertSessionHasErrors('code');
        $this->assertGuest();

        $this->post('/two-factor', ['code' => $totp->code($secret)])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_recovery_code_is_single_use(): void
    {
        $totp = app(TotpService::class);
        $recovery = $totp->generateRecoveryCodes(1);
        $secret = $totp->generateSecret();
        $user = $this->makeUser([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => [$recovery[0]['hash']],
        ]);

        $this->post('/login', [
            'identifier' => 'user@example.test',
            'password' => 'secret-password',
        ]);

        $this->post('/two-factor', ['code' => $recovery[0]['code']])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertSame([], $user->fresh()->two_factor_recovery_codes);
        $this->assertDatabaseHas('login_histories', ['user_id' => $user->id, 'reason' => 'recovery_code']);
    }

    public function test_two_factor_challenge_requires_pending_session(): void
    {
        $this->get('/two-factor')->assertRedirect(route('login'));
        $this->post('/two-factor', ['code' => '123456'])->assertRedirect(route('login'));
    }

    public function test_disable_two_factor_requires_password(): void
    {
        $totp = app(TotpService::class);
        $user = $this->makeUser(['two_factor_secret' => $totp->generateSecret()]);

        $this->actingAs($user)->delete('/security/two-factor', ['current_password' => 'wrong'])
            ->assertSessionHasErrors('current_password');
        $this->assertNotNull($user->fresh()->two_factor_secret);

        $this->actingAs($user)->delete('/security/two-factor', ['current_password' => 'secret-password'])
            ->assertSessionHas('status');

        $fresh = $user->fresh();
        $this->assertNull($fresh->two_factor_secret);
        $this->assertNull($fresh->two_factor_recovery_codes);
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.two_factor_disabled', 'subject_id' => $user->id]);
    }

    public function test_totp_and_otp_chain(): void
    {
        Notification::fake();
        $totp = app(TotpService::class);
        $secret = $totp->generateSecret();
        $user = $this->makeUser([
            'two_factor_secret' => $secret,
            'otp_enabled' => true,
        ]);

        $this->post('/login', [
            'identifier' => 'user@example.test',
            'password' => 'secret-password',
        ])->assertRedirect(route('two-factor.verify'));

        $this->post('/two-factor', ['code' => $totp->code($secret)])
            ->assertRedirect(route('otp.verify'));

        $this->assertGuest();
        $this->assertDatabaseHas('user_verifications', ['user_id' => $user->id]);
    }
}
