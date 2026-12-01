<?php

namespace Tests\Feature;

use App\Models\Campus;
use App\Models\Institution;
use App\Models\Permission;
use App\Models\Role;
use App\Models\SystemIntegration;
use App\Models\User;
use App\Models\UserRole;
use App\Services\Payments\PaymentFactory;
use App\Services\Payments\Exceptions\PaymentException;
use App\Services\Sms\Exceptions\SmsProviderException;
use App\Services\Sms\SmsFactory;
use App\Support\IntegrationRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SystemIntegrationsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $institution = Institution::create(['name_en' => 'I', 'status' => 'active']);
        Campus::create(['institution_id' => $institution->id, 'code' => 'C', 'name_en' => 'C', 'type' => 'mixed', 'status' => 'active']);

        $role = Role::create(['institution_id' => null, 'key' => 't_'.uniqid(), 'name' => 'T', 'is_system' => false]);
        $p = Permission::firstOrCreate(['key' => 'integrations.manage'], ['module' => 'system', 'description' => 'integrations.manage']);
        $role->permissions()->attach($p->id);
        $this->admin = User::factory()->create(['institution_id' => $institution->id, 'password' => Hash::make('x'), 'must_change_password' => false]);
        UserRole::create(['user_id' => $this->admin->id, 'role_id' => $role->id, 'starts_on' => now()->subDay()->toDateString()]);
    }

    public function test_index_syncs_registry_rows_from_config(): void
    {
        $this->actingAs($this->admin)->get('/admin/integrations')
            ->assertOk()
            ->assertSee('BulkSMSBD')
            ->assertSee('bKash')
            ->assertSee('SSLCommerz');

        $this->assertDatabaseHas('system_integrations', ['key' => 'sms.bulksmsbd']);
        $this->assertDatabaseHas('system_integrations', ['key' => 'payments.bkash']);
        $this->assertDatabaseHas('system_integrations', ['key' => 'mail.default']);
        $this->assertDatabaseHas('system_integrations', ['key' => 'storage.default']);
    }

    public function test_deactivated_sms_provider_blocks_factory(): void
    {
        IntegrationRegistry::sync();
        SystemIntegration::where('key', 'sms.bulksmsbd')->update(['is_active' => false]);
        IntegrationRegistry::forget('sms.bulksmsbd');

        $this->expectException(SmsProviderException::class);
        SmsFactory::make('bulksmsbd');
    }

    public function test_deactivated_payment_gateway_blocks_factory(): void
    {
        IntegrationRegistry::sync();
        SystemIntegration::where('key', 'payments.bkash')->update(['is_active' => false]);
        IntegrationRegistry::forget('payments.bkash');

        $this->expectException(PaymentException::class);
        PaymentFactory::make('bkash');
    }

    public function test_toggle_flips_active_and_busts_cache(): void
    {
        IntegrationRegistry::sync();
        $row = SystemIntegration::where('key', 'sms.bulksmsbd')->sole();
        $row->update(['is_active' => true]);
        IntegrationRegistry::forget('sms.bulksmsbd');
        $this->assertTrue(IntegrationRegistry::isActive('sms.bulksmsbd'));

        $this->actingAs($this->admin)
            ->post("/admin/integrations/{$row->id}/toggle")
            ->assertRedirect();

        $this->assertFalse($row->fresh()->is_active);
        $this->assertFalse(IntegrationRegistry::isActive('sms.bulksmsbd'));
    }

    public function test_test_action_records_result_without_network_for_unconfigured(): void
    {
        IntegrationRegistry::sync();
        $row = SystemIntegration::where('key', 'payments.bkash')->sole();

        $this->actingAs($this->admin)
            ->post("/admin/integrations/{$row->id}/test")
            ->assertRedirect();

        $row->refresh();
        $this->assertNotNull($row->last_tested_at);
        $this->assertFalse($row->settings['last_test']['ok']);
        $this->assertStringContainsString('credentials', strtolower($row->settings['last_test']['message']));
    }

    public function test_settings_update_rejects_invalid_json(): void
    {
        IntegrationRegistry::sync();
        $row = SystemIntegration::where('key', 'sms.bulksmsbd')->sole();

        $this->actingAs($this->admin)
            ->put("/admin/integrations/{$row->id}", ['settings' => '{not json'])
            ->assertSessionHas('error');

        $this->actingAs($this->admin)
            ->put("/admin/integrations/{$row->id}", ['settings' => '{"foo":"bar"}'])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame(['foo' => 'bar'], $row->fresh()->settings);
    }
}
