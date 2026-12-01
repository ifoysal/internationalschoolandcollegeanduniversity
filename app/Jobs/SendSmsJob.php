<?php

namespace App\Jobs;

use App\Models\SmsLog;
use App\Services\Sms\SmsCampaignService;
use App\Services\Sms\SmsFactory;
use App\Services\Sms\SmsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Queued SMS send with exponential backoff. The SmsLog row is created
 * upfront (status=queued) by SmsService::queue() or SmsCampaignService;
 * this job performs the provider call and updates it. Logs cancelled
 * after dispatch are skipped.
 */
class SendSmsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 60, 300];

    public function __construct(public SmsLog $smsLog) {}

    public function handle(SmsService $sms, SmsCampaignService $campaigns): void
    {
        $this->smsLog->refresh();

        if ($this->smsLog->status !== 'queued') {
            return;
        }

        $provider = SmsFactory::make($this->smsLog->provider);
        $message = new \App\Services\Sms\DTO\SmsMessage(
            to: $this->smsLog->recipient,
            body: $this->smsLog->body,
            reference: (string) $this->smsLog->id,
            senderId: $this->smsLog->sender_id,
        );

        try {
            $result = $provider->send($message);
        } catch (\Throwable $e) {
            $this->smsLog->update([
                'status' => 'failed',
                'error' => \Illuminate\Support\Str::limit($e->getMessage(), 500),
            ]);
            $this->smsLog->campaign?->increment('failed_count');
            if ($campaign = $this->smsLog->campaign) {
                $campaigns->refreshStatus($campaign);
            }
            throw $e;
        }

        $this->smsLog->update([
            'status' => $result->success ? 'sent' : 'failed',
            'provider_message_id' => $result->providerMessageId,
            'error' => $result->success ? null : \Illuminate\Support\Str::limit((string) $result->error, 500),
            'sent_at' => $result->success ? now() : null,
        ]);

        if ($campaign = $this->smsLog->campaign) {
            $campaign->increment($result->success ? 'sent_count' : 'failed_count');
            $campaigns->refreshStatus($campaign);
        }
    }
}
