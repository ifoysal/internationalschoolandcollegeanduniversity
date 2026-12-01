<?php

namespace App\Services\Sms;

use App\Jobs\ProcessScheduledSmsCampaign;
use App\Jobs\SendSmsJob;
use App\Models\SmsCampaign;
use App\Models\SmsLog;
use App\Models\Student;
use App\Models\User;
use App\Support\BdPhone;
use App\Support\Settings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Campaign lifecycle: recipient resolution (normalised + deduplicated),
 * log creation, queue dispatch, scheduling, retry and cancel.
 */
class SmsCampaignService
{
    /**
     * Active users with a normalisable BD phone, filtered by audience and
     * optional campus. Phones are deduplicated so one number never gets
     * two copies of the same campaign.
     *
     * @return \Illuminate\Support\LazyCollection<int, array{user_id: string, phone: string}>
     */
    public function recipients(string $institutionId, array $filters): \Illuminate\Support\LazyCollection
    {
        $studentUserIds = Student::where('institution_id', $institutionId)
            ->whereNotNull('user_id')->pluck('user_id');

        $campusUserIds = null;
        if (! empty($filters['campus_id'])) {
            $campusUserIds = Student::whereHas('enrollments', fn ($e) => $e->where('campus_id', $filters['campus_id']))
                ->whereNotNull('user_id')->pluck('user_id');
        }

        $seen = [];

        return User::where('institution_id', $institutionId)
            ->where('status', 'active')
            ->whereNotNull('phone')->where('phone', '!=', '')
            ->when(($filters['audience'] ?? 'all') === 'students', fn ($q) => $q->whereIn('id', $studentUserIds))
            ->when(($filters['audience'] ?? 'all') === 'staff_guardians', fn ($q) => $q->whereNotIn('id', $studentUserIds))
            ->when($campusUserIds !== null, fn ($q) => $q->whereIn('id', $campusUserIds->isEmpty() ? ['__none__'] : $campusUserIds))
            ->select('id', 'phone')
            ->lazyById(500)
            ->map(function (User $u) use (&$seen) {
                $phone = BdPhone::normalize($u->phone);
                if ($phone === null || isset($seen[$phone])) {
                    return null;
                }
                $seen[$phone] = true;

                return ['user_id' => $u->id, 'phone' => $phone];
            })
            ->filter()
            ->values();
    }

    public function previewCount(string $institutionId, array $filters): int
    {
        return $this->recipients($institutionId, $filters)->count();
    }

    /**
     * Persist the campaign and either dispatch it now or schedule it.
     * Returns the campaign; throws when the audience resolves to zero
     * reachable recipients (unless scheduling — still rejected).
     */
    public function create(array $data, User $user): SmsCampaign
    {
        $purpose = $data['purpose'] ?? 'promotional';
        if ($purpose === 'promotional' && ! Settings::bool('sms_allow_promotional', true, $user->institution_id)) {
            throw new \RuntimeException(__('portal.sms.promotional_disabled'));
        }

        $filters = [
            'audience' => $data['audience'],
            'campus_id' => $data['campus_id'] ?? null,
        ];

        $scheduledAt = ! empty($data['scheduled_at']) ? \Illuminate\Support\Carbon::parse($data['scheduled_at']) : null;
        $isScheduled = $scheduledAt !== null && $scheduledAt->isFuture();

        $campaign = SmsCampaign::create([
            'institution_id' => $user->institution_id,
            'campus_id' => $data['campus_id'] ?? null,
            'created_by' => $user->id,
            'template_id' => $data['template_id'] ?? null,
            'name' => $data['name'],
            'body' => $data['body'],
            'audience' => $data['audience'],
            'purpose' => $purpose,
            'sender_id' => $data['sender_id'] ?? (Settings::string('sms_default_sender_id', '', $user->institution_id) ?: null),
            'status' => $isScheduled ? 'scheduled' : 'sending',
            'scheduled_at' => $scheduledAt,
            'recipient_count' => $this->previewCount($user->institution_id, $filters),
        ]);

        if ($campaign->recipient_count === 0) {
            $campaign->delete();

            throw new \RuntimeException(__('portal.sms.no_recipients'));
        }

        if ($isScheduled) {
            ProcessScheduledSmsCampaign::dispatch($campaign)->delay($scheduledAt);
        } else {
            $this->dispatch($campaign);
        }

        return $campaign;
    }

    /**
     * Materialise sms_logs for every resolved recipient and queue the
     * send jobs. Safe to call once per campaign — logs are only created
     * when the campaign has none yet.
     */
    public function dispatch(SmsCampaign $campaign): void
    {
        if ($campaign->status === 'cancelled' || $campaign->status === 'sent'
            || $campaign->status === 'partial' || $campaign->status === 'failed') {
            return;
        }

        if ($campaign->logs()->exists()) {
            $this->refreshStatus($campaign);

            return;
        }

        $filters = [
            'audience' => $campaign->audience,
            'campus_id' => $campaign->campus_id,
        ];

        $recipients = $this->recipients($campaign->institution_id, $filters);

        DB::transaction(function () use ($campaign, $recipients) {
            $campaign->update(['status' => 'sending', 'started_at' => $campaign->started_at ?? now()]);

            $inserted = 0;
            foreach ($recipients->chunk(200) as $chunk) {
                $now = now();
                $logs = [];
                foreach ($chunk as $recipient) {
                    $logs[] = [
                        'id' => (string) Str::ulid(),
                        'institution_id' => $campaign->institution_id,
                        'user_id' => $recipient['user_id'],
                        'recipient' => $recipient['phone'],
                        'body' => $campaign->body,
                        'provider' => config('sms.default'),
                        'sender_id' => $campaign->sender_id,
                        'purpose' => $campaign->purpose,
                        'sms_campaign_id' => $campaign->id,
                        'status' => 'queued',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
                SmsLog::insert($logs);
                $inserted += count($logs);

                // Phones are unique per campaign, so this selects exactly
                // the rows just inserted for this chunk.
                $queued = SmsLog::where('sms_campaign_id', $campaign->id)
                    ->where('status', 'queued')
                    ->whereIn('recipient', $chunk->pluck('phone'))
                    ->get();
                foreach ($queued as $log) {
                    SendSmsJob::dispatch($log);
                }
            }

            $campaign->update(['recipient_count' => $inserted]);
        });
    }

    /** Re-queue failed deliveries; returns the number re-queued. */
    public function retryFailed(SmsCampaign $campaign): int
    {
        $failed = SmsLog::where('sms_campaign_id', $campaign->id)
            ->where('status', 'failed')->get();

        foreach ($failed as $log) {
            $log->update(['status' => 'queued', 'error' => null, 'sent_at' => null]);
            SendSmsJob::dispatch($log);
        }

        $campaign->decrement('failed_count', $failed->count());
        $campaign->update(['status' => 'sending', 'completed_at' => null]);

        return $failed->count();
    }

    /** Cancel pending deliveries; in-flight provider calls finish. */
    public function cancel(SmsCampaign $campaign): void
    {
        SmsLog::where('sms_campaign_id', $campaign->id)
            ->where('status', 'queued')
            ->update(['status' => 'cancelled']);

        $campaign->update(['status' => 'cancelled', 'completed_at' => now()]);
    }

    /**
     * Terminal-status computation after each send: once no queued logs
     * remain the campaign is sent / partial / failed.
     */
    public function refreshStatus(SmsCampaign $campaign): void
    {
        if (in_array($campaign->status, ['scheduled', 'cancelled', 'sent', 'partial', 'failed'], true)) {
            return;
        }

        $campaign->refresh();

        if ($campaign->logs()->where('status', 'queued')->exists()) {
            return;
        }

        $status = match (true) {
            $campaign->sent_count > 0 && $campaign->failed_count > 0 => 'partial',
            $campaign->sent_count > 0 => 'sent',
            default => 'failed',
        };

        $campaign->update(['status' => $status, 'completed_at' => now()]);
    }
}
