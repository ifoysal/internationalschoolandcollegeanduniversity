<?php

namespace Tests\Feature;

use App\Models\LoginHistory;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AuthFlowTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'password' => Hash::make('secret-password'),
            'status' => 'active',
        ], $attributes));
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_login_with_email_and_password_succeeds(): void
    {
        $user = $this->makeUser(['email' => 'teacher@school.test']);

        $response = $this->post('/login', [
            'identifier' => 'teacher@school.test',
            'password' => 'secret-password',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('login_histories', [
            'user_id' => $user->id,
            'status' => 'success',
        ]);
    }

    public function test_login_with_phone_succeeds(): void
    {
        $user = $this->makeUser(['phone' => '01712345678', 'email' => null]);

        $this->post('/login', [
            'identifier' => '01712345678',
            'password' => 'secret-password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_password_fails_and_records_history(): void
    {
        $user = $this->makeUser();

        $this->from('/login')->post('/login', [
            'identifier' => $user->email,
            'password' => 'wrong',
        ])->assertSessionHasErrors('identifier');

        $this->assertGuest();
        $this->assertDatabaseHas('login_histories', [
            'user_id' => $user->id,
            'status' => 'failed',
            'reason' => 'invalid_password',
        ]);
    }

    public function test_login_is_throttled_after_five_attempts(): void
    {
        $user = $this->makeUser();

        foreach (range(1, 5) as $i) {
            $this->post('/login', [
                'identifier' => $user->email,
                'password' => 'wrong',
            ]);
        }

        $this->post('/login', [
            'identifier' => $user->email,
            'password' => 'secret-password',
        ])->assertSessionHasErrors('identifier');

        $this->assertGuest();
    }

    public function test_suspended_account_cannot_login(): void
    {
        $this->makeUser(['status' => 'suspended']);

        $this->post('/login', [
            'identifier' => 'x@y.z',
            'password' => 'secret-password',
        ])->assertSessionHasErrors('identifier');
    }

    public function test_must_change_password_redirects_to_change_form(): void
    {
        $user = $this->makeUser(['must_change_password' => true]);

        $this->actingAs($user)->get('/dashboard')
            ->assertRedirect(route('password.change'));
    }

    public function test_change_password_clears_flag_and_allows_dashboard(): void
    {
        $user = $this->makeUser(['must_change_password' => true]);

        $this->actingAs($user)->put('/change-password', [
            'current_password' => 'secret-password',
            'password' => 'new-secret-123',
            'password_confirmation' => 'new-secret-123',
        ])->assertRedirect(route('dashboard'));

        $this->assertFalse($user->fresh()->must_change_password);
        $this->assertTrue(Hash::check('new-secret-123', $user->fresh()->password));

        $this->actingAs($user->fresh())->get('/dashboard')->assertOk();
    }

    public function test_logout_ends_session(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_permission_middleware_blocks_users_without_permission(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->get('/admin/dashboard')->assertForbidden();
    }

    public function test_permission_middleware_allows_granted_permission(): void
    {
        $permission = Permission::create([
            'key' => 'institution.view',
            'module' => 'institution',
            'description' => 'test',
        ]);
        $role = Role::create([
            'institution_id' => null,
            'key' => 'institution_admin',
            'name' => 'Institution Admin',
            'is_system' => true,
        ]);
        $role->permissions()->attach($permission->id);

        $user = $this->makeUser();
        UserRole::create([
            'user_id' => $user->id,
            'role_id' => $role->id,
            'starts_on' => now()->toDateString(),
        ]);

        $this->actingAs($user)->get('/admin/dashboard')->assertOk();
    }
}
