<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\SmsLog;
use App\Models\User;
use Tests\TestCase;

class SmsOtpChannelTest extends TestCase
{
    use RefreshDatabase;

    public function test_sms_channel_queues_otp_sms(): void
    {
        config(['sms.providers.bulksmsbd' => [
            'driver' => 'bulksmsbd', 'api_key' => 'k', 'sender_id' => 'S',
            'base_url' => 'https://bulksmsbd.test/api',
        ]]);
        config(['sms.default' => 'bulksmsbd']);
        \Illuminate\Support\Facades\Queue::fake();

        $user = User::factory()->create(['phone' => '01712345678', 'institution_id' => null]);
        $notification = new \App\Notifications\OtpCodeNotification('123456', 'sms');

        $this->assertContains(\App\Notifications\Channels\SmsChannel::class, $notification->via($user));

        (new \App\Notifications\Channels\SmsChannel(app(\App\Services\Sms\SmsService::class)))
            ->send($user, $notification);

        $log = SmsLog::sole();
        $this->assertSame('otp', $log->purpose);
        $this->assertSame('01712345678', $log->recipient);
        \Illuminate\Support\Facades\Queue::assertPushed(\App\Jobs\SendSmsJob::class);
    }
}
