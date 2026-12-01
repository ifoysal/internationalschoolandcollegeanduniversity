<?php

namespace App\Jobs;

use App\Models\SmsCampaign;
use App\Services\Sms\SmsCampaignService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Fires at a campaign's scheduled_at and materialises + dispatches its
 * queued sends. No-op if the campaign was cancelled meanwhile.
 */
class ProcessScheduledSmsCampaign implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [30, 120, 600];

    public function __construct(public SmsCampaign $campaign) {}

    public function handle(SmsCampaignService $campaigns): void
    {
        $this->campaign->refresh();

        if ($this->campaign->status !== 'scheduled') {
            return;
        }

        $campaigns->dispatch($this->campaign);
    }
}
