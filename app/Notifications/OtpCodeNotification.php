<?php

namespace App\Notifications;

use App\Notifications\Channels\SmsChannel;
use App\Services\OtpService;
use App\Services\Sms\DTO\SmsMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OtpCodeNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $code,
        private readonly string $channel,
    ) {}

    public function via(object $notifiable): array
    {
        return match ($this->channel) {
            'email' => ['mail'],
            'sms' => [SmsChannel::class],
            default => [],
        };
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('auth.otp.subject'))
            ->line(__('auth.otp.line_code', ['code' => $this->code]))
            ->line(__('auth.otp.line_expiry', ['minutes' => OtpService::TTL_MINUTES]))
            ->line(__('auth.otp.line_ignore'));
    }

    public function toSms(object $notifiable): SmsMessage
    {
        return new SmsMessage(
            to: (string) $notifiable->phone,
            body: __('auth.otp.sms_body', [
                'code' => $this->code,
                'minutes' => OtpService::TTL_MINUTES,
            ]),
        );
    }
}
