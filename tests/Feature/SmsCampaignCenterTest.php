<?php

namespace Tests\Feature;

use App\Jobs\ProcessScheduledSmsCampaign;
use App\Jobs\SendSmsJob;
use App\Models\Campus;
use App\Models\Institution;
use App\Models\Permission;
use App\Models\Role;
use App\Models\SmsCampaign;
use App\Models\SmsLog;
use App\Models\SmsTemplate;
use App\Models\Student;
use App\Models\User;
use App\Models\UserRole;
use App\Services\Sms\SmsCampaignService;
use App\Services\Sms\SmsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class SmsCampaignCenterTest extends TestCase
{
    use RefreshDatabase;

    private Institution $institution;

    private Campus $campus;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->institution = Institution::create(['name_en' => 'Test Inst', 'status' => 'active']);
        $this->campus = Campus::create([
            'institution_id' => $this->institution->id, 'code' => 'MAIN',
            'name_en' => 'Main Campus', 'status' => 'active',
        ]);

        config(['sms.providers.bulksmsbd' => [
            'driver' => 'bulksmsbd', 'label' => 'BulkSMSBD', 'api_key' => 'test-key',
            'sender_id' => 'TestSender', 'base_url' => 'https://bulksmsbd.test/api',
        ]]);
        config(['sms.default' => 'bulksmsbd']);

        $role = Role::create(['institution_id' => null, 'key' => 't_'.uniqid(), 'name' => 'T', 'is_system' => false]);
        foreach (['integrations.manage', 'audit.view', 'audit.export', 'students.view', 'users.view'] as $key) {
            $p = Permission::firstOrCreate(['key' => $key], ['module' => 'system', 'description' => $key]);
            $role->permissions()->attach($p->id);
        }
        $this->admin = User::factory()->create([
            'institution_id' => $this->institution->id,
            'password' => Hash::make('x'), 'must_change_password' => false,
            'phone' => null, 'email' => 'admin-'.uniqid().'@test.local',
        ]);
        UserRole::create(['user_id' => $this->admin->id, 'role_id' => $role->id, 'starts_on' => now()->subDay()->toDateString()]);
    }

    private function phoneUser(?string $phone, ?string $institutionId = null): User
    {
        return User::factory()->create([
            'institution_id' => $institutionId ?? $this->institution->id,
            'phone' => $phone, 'status' => 'active',
        ]);
    }

    public function test_preview_counts_and_dedupes_phones(): void
    {
        $this->phoneUser('01711111111');
        $this->phoneUser('8801711111111'); // same number, intl format
        $this->phoneUser('01722222222');
        $this->phoneUser('12345');        // invalid — skipped
        $this->phoneUser(null);

        $response = $this->actingAs($this->admin)->postJson(route('admin.sms.campaigns.preview'), [
            'audience' => 'all',
        ]);

        $response->assertOk()->assertJson(['count' => 2]);
    }

    public function test_campaign_store_normalises_and_dedupes_recipients(): void
    {
        Queue::fake();
        $u1 = $this->phoneUser('01711111111');
        $this->phoneUser('8801711111111');
        $this->phoneUser('01722222222');

        $this->actingAs($this->admin)->post(route('admin.sms.campaigns.store'), [
            'name' => 'Notice', 'body' => 'Hello', 'audience' => 'all',
        ])->assertRedirect();

        $campaign = SmsCampaign::sole();
        $this->assertSame('sending', $campaign->status);
        $this->assertSame(2, $campaign->recipient_count);
        $this->assertSame(2, SmsLog::count());
        $this->assertSame('01711111111', SmsLog::where('user_id', $u1->id)->sole()->recipient);
        Queue::assertPushed(SendSmsJob::class, 2);
    }

    public function test_scheduled_campaign_waits_for_process_job(): void
    {
        Queue::fake();
        $this->phoneUser('01711111111');

        $this->actingAs($this->admin)->post(route('admin.sms.campaigns.store'), [
            'name' => 'Later', 'body' => 'Scheduled', 'audience' => 'all',
            'scheduled_at' => now()->addDay()->format('Y-m-d\TH:i'),
        ])->assertRedirect();

        $campaign = SmsCampaign::sole();
        $this->assertSame('scheduled', $campaign->status);
        $this->assertSame(0, SmsLog::count());
        Queue::assertPushed(ProcessScheduledSmsCampaign::class, 1);
        Queue::assertNotPushed(SendSmsJob::class);
    }

    public function test_process_scheduled_campaign_dispatches_logs(): void
    {
        Queue::fake();
        $this->phoneUser('01711111111');

        $campaign = app(SmsCampaignService::class)->create([
            'name' => 'Later', 'body' => 'Hi', 'audience' => 'all',
            'scheduled_at' => now()->addHour()->toDateTimeString(),
        ], $this->admin);

        $this->assertSame('scheduled', $campaign->status);

        (new ProcessScheduledSmsCampaign($campaign))->handle(app(SmsCampaignService::class));

        $this->assertSame('sending', $campaign->fresh()->status);
        $this->assertSame(1, SmsLog::count());
        Queue::assertPushed(SendSmsJob::class, 1);
    }

    public function test_cancel_marks_queued_logs_cancelled_and_job_skips(): void
    {
        Queue::fake();
        $this->phoneUser('01711111111');

        $campaign = SmsCampaign::create([
            'institution_id' => $this->institution->id, 'name' => 'C', 'body' => 'B',
            'audience' => 'all', 'status' => 'sending', 'recipient_count' => 1,
        ]);
        $log = SmsLog::create([
            'institution_id' => $this->institution->id, 'recipient' => '01711111111',
            'body' => 'B', 'provider' => 'bulksmsbd', 'status' => 'queued',
            'sms_campaign_id' => $campaign->id,
        ]);

        $this->actingAs($this->admin)->post(route('admin.sms.campaigns.cancel', $campaign))->assertRedirect();

        $this->assertSame('cancelled', $campaign->fresh()->status);
        $this->assertSame('cancelled', $log->fresh()->status);

        // The queued job must not hit the provider for cancelled logs.
        Http::fake();
        (new SendSmsJob($log->fresh()))->handle(app(SmsService::class), app(SmsCampaignService::class));
        Http::assertNothingSent();
        $this->assertSame('cancelled', $log->fresh()->status);
    }

    public function test_retry_failed_requeues_logs(): void
    {
        Queue::fake();
        $campaign = SmsCampaign::create([
            'institution_id' => $this->institution->id, 'name' => 'C', 'body' => 'B',
            'audience' => 'all', 'status' => 'partial', 'recipient_count' => 2,
            'sent_count' => 1, 'failed_count' => 1,
        ]);
        SmsLog::create([
            'institution_id' => $this->institution->id, 'recipient' => '01711111111',
            'body' => 'B', 'provider' => 'bulksmsbd', 'status' => 'failed',
            'sms_campaign_id' => $campaign->id, 'error' => 'boom',
        ]);

        $this->actingAs($this->admin)->post(route('admin.sms.campaigns.retry', $campaign))->assertRedirect();

        $this->assertSame('sending', $campaign->fresh()->status);
        $this->assertSame(0, $campaign->fresh()->failed_count);
        $this->assertSame('queued', SmsLog::sole()->status);
        Queue::assertPushed(SendSmsJob::class, 1);
    }

    public function test_send_job_marks_campaign_sent_and_partial(): void
    {
        Http::fake(['bulksmsbd.test/*' => Http::response(['status' => 'SUCCESS', 'message_id' => 'M1'])]);

        $campaign = SmsCampaign::create([
            'institution_id' => $this->institution->id, 'name' => 'C', 'body' => 'B',
            'audience' => 'all', 'status' => 'sending', 'recipient_count' => 1,
        ]);
        $log = SmsLog::create([
            'institution_id' => $this->institution->id, 'recipient' => '01711111111',
            'body' => 'B', 'provider' => 'bulksmsbd', 'status' => 'queued',
            'sms_campaign_id' => $campaign->id,
        ]);

        (new SendSmsJob($log))->handle(app(SmsService::class), app(SmsCampaignService::class));

        $fresh = $campaign->fresh();
        $this->assertSame('sent', $fresh->status);
        $this->assertSame(1, $fresh->sent_count);
        $this->assertNotNull($fresh->completed_at);
    }

    public function test_campaign_detail_page_shows_stats_and_logs(): void
    {
        $campaign = SmsCampaign::create([
            'institution_id' => $this->institution->id, 'name' => 'Detail', 'body' => 'B',
            'audience' => 'all', 'status' => 'sending', 'recipient_count' => 1,
        ]);
        SmsLog::create([
            'institution_id' => $this->institution->id, 'recipient' => '01711111111',
            'body' => 'B', 'provider' => 'bulksmsbd', 'status' => 'sent',
            'sms_campaign_id' => $campaign->id, 'sent_at' => now(),
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.sms.campaigns.show', $campaign))
            ->assertOk()->assertSee('Detail')->assertSee('01711111111');
    }

    public function test_templates_crud_scoped_to_institution(): void
    {
        $this->actingAs($this->admin)->post(route('admin.sms.templates.store'), [
            'name' => 'Fee reminder', 'body' => 'Dear parent, fee due.', 'purpose' => 'transactional',
            'is_active' => '1',
        ])->assertRedirect(route('admin.sms.templates.index'));

        $tpl = SmsTemplate::sole();
        $this->assertSame($this->institution->id, $tpl->institution_id);
        $this->assertTrue($tpl->is_active);

        $this->actingAs($this->admin)->put(route('admin.sms.templates.update', $tpl), [
            'name' => 'Fee reminder 2', 'body' => 'Updated body', 'is_active' => '0',
        ])->assertRedirect();
        $this->assertFalse($tpl->fresh()->is_active);

        // Cross-institution template is invisible (global scope → 404).
        $other = Institution::create(['name_en' => 'Other', 'status' => 'active']);
        $foreign = SmsTemplate::create(['institution_id' => $other->id, 'name' => 'X', 'body' => 'Y']);
        $this->actingAs($this->admin)->delete(route('admin.sms.templates.destroy', $foreign))->assertNotFound();
    }

    public function test_zero_recipients_campaign_is_rejected(): void
    {
        $this->actingAs($this->admin)->post(route('admin.sms.campaigns.store'), [
            'name' => 'Empty', 'body' => 'Hi', 'audience' => 'students',
        ])->assertRedirect();

        $this->assertSame(0, SmsCampaign::count());
        $this->assertSame(0, SmsLog::count());
    }

    public function test_sms_pages_render(): void
    {
        $this->actingAs($this->admin)->get(route('admin.sms.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.sms.campaigns.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.sms.templates.index'))->assertOk();
    }

    public function test_audit_log_browser_and_export(): void
    {
        \App\Models\AuditLog::create([
            'actor_id' => $this->admin->id, 'action' => 'test.action',
            'subject_type' => User::class, 'subject_id' => $this->admin->id,
        ]);

        $this->actingAs($this->admin)->get(route('admin.audit-logs.index'))
            ->assertOk()->assertSee('test.action');

        $this->actingAs($this->admin)->get(route('admin.audit-logs.export'))
            ->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_global_search_returns_permission_gated_results(): void
    {
        Student::create([
            'institution_id' => $this->institution->id, 'student_no' => 'STU-42', 'status' => 'active',
        ]);

        $this->actingAs($this->admin)->get(route('admin.search.index', ['q' => 'STU-42']))
            ->assertOk()->assertSee('STU-42');
    }
}
