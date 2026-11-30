<?php

namespace App\Services\Sms;

use App\Events\Sms\SmsSent;
use App\Models\SmsLog;
use App\Services\Sms\Contracts\SmsProvider;
use App\Services\Sms\DTO\OtpRequest;
use App\Services\Sms\DTO\SmsMessage;
use App\Services\Sms\DTO\SmsResult;
use App\Services\Sms\Exceptions\SmsException;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * SMS orchestration: resolves the active provider, sends, and records an
 * sms_logs row for every attempt (queued → sent/failed).
 */
class SmsService
{
    private ?SmsProvider $resolved = null;

    public function __construct(private ?string $providerKey = null) {}

    public function provider(): SmsProvider
    {
        return $this->resolved ??= SmsFactory::make($this->providerKey);
    }

    /** Send synchronously (used by console/tests). Prefer dispatch() in requests. */
    public function sendNow(SmsMessage $message, ?string $institutionId = null, ?string $userId = null, string $purpose = 'transactional'): SmsResult
    {
        if (! config('sms.enabled', true)) {
            throw new SmsException('SMS sending is disabled.');
        }

        $provider = $this->provider();
        $log = $this->log($message, $institutionId, $userId, $purpose, $provider->key());

        try {
            $result = $provider->send($message);
        } catch (Throwable $e) {
            $log->update(['status' => 'failed', 'error' => \Illuminate\Support\Str::limit($e->getMessage(), 500)]);
            Log::channel('sms')->warning('send failed', ['to' => $message->to, 'error' => $e->getMessage()]);
            throw $e;
        }

        $log->update([
            'status' => $result->success ? 'sent' : 'failed',
            'provider_message_id' => $result->providerMessageId,
            'error' => $result->success ? null : \Illuminate\Support\Str::limit((string) $result->error, 500),
            'sent_at' => $result->success ? now() : null,
        ]);

        if ($result->success) {
            SmsSent::dispatch($log->fresh());
        }

        return $result;
    }

    public function sendOtpNow(OtpRequest $otp, ?string $institutionId = null, ?string $userId = null): SmsResult
    {
        if (! config('sms.enabled', true)) {
            throw new SmsException('SMS sending is disabled.');
        }

        $provider = $this->provider();
        $log = SmsLog::create([
            'institution_id' => $institutionId,
            'user_id' => $userId,
            'recipient' => $otp->to,
            'body' => '[OTP] '.$otp->code,
            'provider' => $provider->key(),
            'purpose' => 'otp',
            'status' => 'queued',
        ]);

        try {
            $result = $provider->sendOtp($otp);
        } catch (Throwable $e) {
            $log->update(['status' => 'failed', 'error' => \Illuminate\Support\Str::limit($e->getMessage(), 500)]);
            throw $e;
        }

        $log->update([
            'status' => $result->success ? 'sent' : 'failed',
            'provider_message_id' => $result->providerMessageId,
            'error' => $result->success ? null : \Illuminate\Support\Str::limit((string) $result->error, 500),
            'sent_at' => $result->success ? now() : null,
        ]);

        if ($result->success) {
            SmsSent::dispatch($log->fresh());
        }

        return $result;
    }

    /** Queue an SMS for background delivery; returns the queued log row. */
    public function queue(SmsMessage $message, ?string $institutionId = null, ?string $userId = null, string $purpose = 'transactional'): SmsLog
    {
        if (! config('sms.enabled', true)) {
            throw new SmsException('SMS sending is disabled.');
        }

        $log = $this->log($message, $institutionId, $userId, $purpose, $this->provider()->key());
        \App\Jobs\SendSmsJob::dispatch($log);

        return $log;
    }

    public function balance(): ?int
    {
        return $this->provider()->balance();
    }

    private function log(SmsMessage $message, ?string $institutionId, ?string $userId, string $purpose, string $providerKey): SmsLog
    {
        return SmsLog::create([
            'institution_id' => $institutionId,
            'user_id' => $userId,
            'recipient' => $message->to,
            'body' => $message->body,
            'provider' => $providerKey,
            'purpose' => $purpose,
            'status' => 'queued',
        ]);
    }
}
