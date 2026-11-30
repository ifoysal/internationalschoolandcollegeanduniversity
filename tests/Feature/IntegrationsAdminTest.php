<?php

namespace Tests\Feature;

use App\Models\Campus;
use App\Models\Institution;
use App\Models\PaymentGateway;
use App\Models\Permission;
use App\Models\Role;
use App\Models\SmsCampaign;
use App\Models\SmsLog;
use App\Models\Student;
use App\Models\User;
use App\Models\UserRole;
use App\Services\Payments\PaymentFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class IntegrationsAdminTest extends TestCase
{
    use RefreshDatabase;

    private Institution $institution;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->institution = Institution::create(['name_en' => 'I', 'status' => 'active']);
        Campus::create(['institution_id' => $this->institution->id, 'code' => 'C', 'name_en' => 'C', 'type' => 'mixed', 'status' => 'active']);

        $role = Role::create(['institution_id' => null, 'key' => 't_'.uniqid(), 'name' => 'T', 'is_system' => false]);
        foreach (['integrations.manage', 'reports.view'] as $key) {
            $p = Permission::firstOrCreate(['key' => $key], ['module' => 'system', 'description' => $key]);
            $role->permissions()->attach($p->id);
        }
        $this->admin = User::factory()->create(['institution_id' => $this->institution->id, 'password' => Hash::make('x'), 'must_change_password' => false]);
        UserRole::create(['user_id' => $this->admin->id, 'role_id' => $role->id, 'starts_on' => now()->subDay()->toDateString()]);
    }

    public function test_institution_credentials_override_is_stored_and_used(): void
    {
        config(['payment.gateways.sslcommerz' => [
            'driver' => 'sslcommerz', 'store_id' => 'env-store', 'store_password' => 'env-pass',
            'sandbox_url' => 'https://sandbox.sslcommerz.com', 'mode' => 'sandbox',
        ]]);

        $this->actingAs($this->admin)->post('/admin/payment-gateways/sslcommerz/credentials', [
            'cred' => ['store_id' => 'inst-store', 'store_password' => 'inst-pass'],
        ])->assertRedirect();

        $row = PaymentGateway::where('institution_id', $this->institution->id)->where('key', 'sslcommerz')->sole();
        $this->assertSame('inst-store', $row->config['store_id']);
        $this->assertSame('inst-pass', $row->config['store_password']);

        $driver = PaymentFactory::make('sslcommerz', $this->institution->id);
        $ref = new \ReflectionProperty($driver, 'config');
        $ref->setAccessible(true);
        $this->assertSame('inst-store', $ref->getValue($driver)['store_id']);
    }

    public function test_blank_credential_fields_keep_existing(): void
    {
        PaymentGateway::create([
            'institution_id' => $this->institution->id, 'key' => 'bkash',
            'config' => ['app_key' => 'keep'], 'is_active' => true,
        ]);

        $this->actingAs($this->admin)->post('/admin/payment-gateways/bkash/credentials', [
            'cred' => ['app_key' => '', 'app_secret' => 'new-secret'],
        ]);

        $row = PaymentGateway::where('key', 'bkash')->whereNotNull('institution_id')->sole();
        $this->assertSame('keep', $row->config['app_key']);
        $this->assertSame('new-secret', $row->config['app_secret']);
    }

    public function test_sms_campaign_queues_recipients(): void
    {
        Queue::fake();
        $student = Student::create(['institution_id' => $this->institution->id, 'student_no' => 'S1', 'status' => 'active', 'user_id' => User::factory()->create([
            'institution_id' => $this->institution->id, 'phone' => '01711111111', 'status' => 'active',
        ])->id]);
        User::factory()->create(['institution_id' => $this->institution->id, 'phone' => '01722222222', 'status' => 'active']); // staff/guardian side
        User::factory()->create(['institution_id' => $this->institution->id, 'phone' => null, 'status' => 'active']); // no phone — skipped

        $this->actingAs($this->admin)->post('/admin/sms/campaigns', [
            'name' => 'Exam notice', 'body' => 'Exam on Friday', 'audience' => 'students',
        ])->assertRedirect();

        $campaign = SmsCampaign::sole();
        $this->assertSame(1, $campaign->recipient_count);
        $this->assertSame('01711111111', SmsLog::sole()->recipient);
        $this->assertSame($campaign->id, SmsLog::sole()->sms_campaign_id);
        Queue::assertPushed(\App\Jobs\SendSmsJob::class, 1);
    }

    public function test_gateway_reconciliation_report_runs(): void
    {
        \App\Models\PaymentTransaction::create([
            'institution_id' => $this->institution->id, 'gateway' => 'sslcommerz',
            'amount_poisha' => 50000, 'currency' => 'BDT', 'status' => 'paid',
        ]);
        \App\Models\PaymentTransaction::create([
            'institution_id' => $this->institution->id, 'gateway' => 'sslcommerz',
            'amount_poisha' => 20000, 'currency' => 'BDT', 'status' => 'refunded',
        ]);

        $response = $this->actingAs($this->admin)->get('/admin/reports/finance.gateway-reconciliation');
        $response->assertOk();
    }
}
