<?php

namespace App\Services\Sms\Drivers;

use App\Services\Sms\DTO\OtpRequest;
use App\Services\Sms\DTO\SmsMessage;
use App\Services\Sms\DTO\SmsResult;
use App\Services\Sms\Exceptions\SmsSendException;

/**
 * AlphaSMS — https://alphasms.com.bd API v2.
 * Auth via `api-key` + `app-name` headers; JSON body.
 */
class AlphaSmsDriver extends AbstractSmsDriver
{
    public function key(): string
    {
        return 'alphasms';
    }

    public function send(SmsMessage $message): SmsResult
    {
        $this->requireConfigured(['api_key', 'app_name']);

        $response = $this->httpSend(fn () => $this->authenticated()
            ->post('/msgsms', [
                'to' => $this->normalizeBdNumber($message->to),
                'message' => $message->body,
            ]));

        $data = $response->json() ?? [];
        $ok = ($data['status'] ?? null) === 'OK'
            || ($data['success'] ?? false) === true
            || ($response->successful() && empty($data['error']));

        if (! $ok) {
            throw new SmsSendException(
                'AlphaSMS send failed: '.($data['message'] ?? $data['error'] ?? $response->status())
            );
        }

        return new SmsResult(
            success: true,
            providerMessageId: isset($data['message_id']) ? (string) $data['message_id'] : null,
            raw: is_array($data) ? $data : [],
        );
    }

    public function sendOtp(OtpRequest $otp): SmsResult
    {
        $this->requireConfigured(['api_key', 'app_name']);

        // AlphaSMS exposes a dedicated OTP route when available.
        $response = $this->httpSend(fn () => $this->authenticated()
            ->post('/otp', [
                'to' => $this->normalizeBdNumber($otp->to),
                'otp' => $otp->code,
            ]));

        $data = $response->json() ?? [];
        $ok = ($data['status'] ?? null) === 'OK' || ($data['success'] ?? false) === true;

        if (! $ok) {
            // Fall back to a plain SMS carrying the code.
            return parent::sendOtp($otp);
        }

        return new SmsResult(true, isset($data['message_id']) ? (string) $data['message_id'] : null, raw: $data);
    }

    public function balance(): ?int
    {
        $this->requireConfigured(['api_key', 'app_name']);

        $response = $this->httpSend(fn () => $this->authenticated()->get('/balance'));
        $data = $response->json() ?? [];
        $balance = $data['balance'] ?? $data['sms_balance'] ?? null;

        return is_numeric($balance) ? (int) $balance : null;
    }

    private function authenticated(): \Illuminate\Http\Client\PendingRequest
    {
        return $this->http()->asJson()->withHeaders([
            'api-key' => $this->config['api_key'],
            'app-name' => $this->config['app_name'],
        ]);
    }
}
