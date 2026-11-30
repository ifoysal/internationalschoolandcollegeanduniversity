<?php

namespace App\Notifications;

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
        return $this->channel === 'email' ? ['mail'] : [];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('auth.otp.subject'))
            ->line(__('auth.otp.line_code', ['code' => $this->code]))
            ->line(__('auth.otp.line_expiry', ['minutes' => \App\Services\OtpService::TTL_MINUTES]))
            ->line(__('auth.otp.line_ignore'));
    }
}
