<?php

namespace App\Notifications\Channels;

use App\Services\Sms\SmsService;
use Illuminate\Notifications\Notification;

/**
 * Custom notification channel that delivers via the configured SMS
 * provider (BulkSMSBD / AlphaSMS). Notifications expose toSms().
 */
class SmsChannel
{
    public function __construct(private SmsService $sms) {}

    public function send(object $notifiable, Notification $notification): void
    {
        $message = $notification->toSms($notifiable);
        $to = $notifiable->phone ?? null;

        if (! $message || ! $to) {
            return;
        }

        $this->sms->queue($message, $notifiable->institution_id ?? null, $notifiable->id ?? null, 'otp');
    }
}
