<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\InstitutionSetting;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use App\Support\Settings;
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

    public function test_settings_helper_reads_typed_values_with_defaults(): void
    {
        InstitutionSetting::create([
            'institution_id' => $this->institution->id,
            'key' => 'finance_late_fee_percent', 'value' => '10',
        ]);
        InstitutionSetting::create([
            'institution_id' => $this->institution->id,
            'key' => 'notifications_sms_enabled', 'value' => '1',
        ]);

        $id = $this->institution->id;
        $this->assertSame(10, Settings::int('finance_late_fee_percent', 0, $id));
        $this->assertTrue(Settings::bool('notifications_sms_enabled', false, $id));
        $this->assertFalse(Settings::bool('notifications_email_enabled', false, $id));
        $this->assertSame(5, Settings::int('missing_key', 5, $id));
        $this->assertSame('fallback', Settings::string('missing_key', 'fallback', $id));
    }

    public function test_saving_settings_flushes_cached_values(): void
    {
        $user = $this->userWithPermissions(['institution.manage']);
        $id = $this->institution->id;

        InstitutionSetting::create([
            'institution_id' => $id, 'key' => 'contact_phone', 'value' => '111',
        ]);
        $this->assertSame('111', Settings::get('contact_phone', null, $id));

        $this->actingAs($user)->put('/admin/settings', [
            'tab' => 'general', 'contact_phone' => '222',
        ])->assertRedirect();

        $this->assertSame('222', Settings::get('contact_phone', null, $id));
    }

    public function test_session_idle_timeout_logs_user_out(): void
    {
        $user = $this->userWithPermissions(['institution.manage']);
        InstitutionSetting::create([
            'institution_id' => $this->institution->id,
            'key' => 'security_session_timeout_minutes', 'value' => '30',
        ]);

        // Fresh activity timestamp → request passes.
        $this->actingAs($user)->withSession(['last_activity_at' => now()->getTimestamp()])
            ->get('/admin/settings')->assertOk();

        // Stale timestamp → forced back to login.
        $this->actingAs($user)->withSession(['last_activity_at' => now()->subHour()->getTimestamp()])
            ->get('/admin/settings')->assertRedirect(route('login'));
    }
}
