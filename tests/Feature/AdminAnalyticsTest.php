<?php

namespace Tests\Feature;

use App\Models\Campus;
use App\Models\Institution;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    private Institution $institution;

    protected function setUp(): void
    {
        parent::setUp();
        $this->institution = Institution::create(['name_en' => 'Test Inst', 'status' => 'active']);
        Campus::create([
            'institution_id' => $this->institution->id, 'code' => 'MAIN',
            'name_en' => 'Main', 'status' => 'active',
        ]);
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

    public function test_analytics_requires_permission(): void
    {
        $user = User::factory()->create([
            'institution_id' => $this->institution->id,
            'password' => Hash::make('x'), 'must_change_password' => false,
        ]);
        $this->actingAs($user)->get('/admin/analytics')->assertForbidden();
    }

    public function test_analytics_page_renders_for_authorized_user(): void
    {
        $user = $this->userWithPermissions(['reports.view']);
        $this->actingAs($user)->get('/admin/analytics')
            ->assertOk()
            ->assertSee(__('portal.analytics.title'));
    }

    public function test_analytics_accepts_campus_filter(): void
    {
        $user = $this->userWithPermissions(['reports.view']);
        $campus = Campus::sole();
        $this->actingAs($user)->get('/admin/analytics?campus_id='.$campus->id)
            ->assertOk();
    }
}
