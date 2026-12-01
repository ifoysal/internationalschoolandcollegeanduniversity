<?php

namespace Tests\Feature;

use App\Jobs\SendSmsJob;
use App\Models\SmsLog;
use App\Services\Sms\DTO\SmsMessage;
use App\Services\Sms\Exceptions\SmsSendException;
use App\Services\Sms\SmsCampaignService;
use App\Services\Sms\SmsFactory;
use App\Services\Sms\SmsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class SmsServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['sms.providers.bulksmsbd' => [
            'driver' => 'bulksmsbd', 'label' => 'BulkSMSBD', 'api_key' => 'test-key',
            'sender_id' => 'TestSender', 'base_url' => 'https://bulksmsbd.test/api',
        ]]);
        config(['sms.providers.alphasms' => [
            'driver' => 'alphasms', 'label' => 'AlphaSMS', 'api_key' => 'ak', 'app_name' => 'app',
            'base_url' => 'https://alphasms.test/v2',
        ]]);
        config(['sms.default' => 'bulksmsbd']);
    }

    public function test_bulksmsbd_send_writes_sms_log(): void
    {
        Http::fake([
            'bulksmsbd.test/*' => Http::response(['status' => 'SUCCESS', 'message_id' => 'MID-1']),
        ]);

        $result = app(SmsService::class)->sendNow(
            new SmsMessage('01712345678', 'Hello'), null, null, 'transactional'
        );

        $this->assertTrue($result->success);
        $this->assertSame('MID-1', $result->providerMessageId);

        $log = SmsLog::sole();
        $this->assertSame('sent', $log->status);
        $this->assertSame('bulksmsbd', $log->provider);
        $this->assertSame('MID-1', $log->provider_message_id);
        $this->assertSame('transactional', $log->purpose);
    }

    public function test_bulksmsbd_failure_marks_log_failed(): void
    {
        Http::fake([
            'bulksmsbd.test/*' => Http::response(['status' => 'FAILED', 'error_text' => 'bad key'], 200),
        ]);

        try {
            app(SmsService::class)->sendNow(new SmsMessage('01712345678', 'Hi'));
            $this->fail('Expected SmsSendException');
        } catch (\Throwable) {
        }

        $this->assertSame('failed', SmsLog::sole()->status);
    }

    public function test_alphasms_send_uses_headers(): void
    {
        config(['sms.default' => 'alphasms']);
        Http::fake([
            'alphasms.test/*' => Http::response(['status' => 'OK', 'message_id' => 'A-1']),
        ]);

        $result = app(SmsService::class)->sendNow(new SmsMessage('8801712345678', 'Hi'));

        $this->assertTrue($result->success);
        Http::assertSent(fn ($r) => $r->hasHeader('api-key', 'ak')
            && $r->hasHeader('app-name', 'app'));
    }

    public function test_queue_dispatches_job_and_marks_queued(): void
    {
        Queue::fake();
        $log = app(SmsService::class)->queue(new SmsMessage('0171', 'Queued msg'), null, null, 'otp');

        $this->assertSame('queued', $log->status);
        Queue::assertPushed(SendSmsJob::class);
    }

    public function test_send_sms_job_delivers_and_updates_log(): void
    {
        Http::fake([
            'bulksmsbd.test/*' => Http::response(['status' => 'SUCCESS', 'message_id' => 'J-1']),
        ]);
        $log = SmsLog::create([
            'recipient' => '01712345678', 'body' => 'Job msg',
            'provider' => 'bulksmsbd', 'status' => 'queued',
        ]);

        (new SendSmsJob($log))->handle(app(SmsService::class), app(SmsCampaignService::class));

        $this->assertSame('sent', $log->fresh()->status);
        $this->assertSame('J-1', $log->fresh()->provider_message_id);
    }

    public function test_unknown_provider_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        SmsFactory::make('twilio');
    }

    public function test_unconfigured_provider_fails(): void
    {
        config(['sms.providers.bulksmsbd.api_key' => null]);
        $this->expectException(SmsSendException::class);
        app(SmsService::class)->sendNow(new SmsMessage('0171', 'x'));
    }
}
