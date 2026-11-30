<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\InstitutionSetting;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminSettingsTest extends TestCase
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

    public function test_settings_requires_permission(): void
    {
        $user = $this->userWithPermissions([]);
        $this->actingAs($user)->get('/admin/settings')->assertForbidden();
    }

    public function test_settings_index_renders_tabs(): void
    {
        $user = $this->userWithPermissions(['institution.manage']);
        $this->actingAs($user)->get('/admin/settings')
            ->assertOk()
            ->assertSee('General')
            ->assertSee('Finance');

        $this->actingAs($user)->get('/admin/settings?tab=security')
            ->assertOk()
            ->assertSee('Session timeout');
    }

    public function test_update_saves_institution_and_setting_fields(): void
    {
        $user = $this->userWithPermissions(['institution.manage']);

        $this->actingAs($user)->put('/admin/settings', [
            'tab' => 'general',
            'name_en' => 'Updated Inst',
            'contact_phone' => '01700000000',
            'contact_email' => 'info@example.com',
        ])->assertRedirect();

        $this->assertSame('Updated Inst', $this->institution->fresh()->name_en);
        $this->assertDatabaseHas('institution_settings', [
            'institution_id' => $this->institution->id,
            'key' => 'contact_phone',
            'value' => '01700000000',
        ]);
    }

    public function test_toggle_stores_zero_when_unchecked(): void
    {
        $user = $this->userWithPermissions(['institution.manage']);

        $this->actingAs($user)->put('/admin/settings', [
            'tab' => 'security',
            'security_session_timeout_minutes' => 60,
        ])->assertRedirect();

        $this->assertSame('0', InstitutionSetting::where('institution_id', $this->institution->id)
            ->where('key', 'security_require_strong_password')->value('value'));
    }
}
