<?php

namespace App\Services\Sms\Drivers;

use App\Services\Sms\DTO\SmsMessage;
use App\Services\Sms\DTO\SmsResult;
use App\Services\Sms\Exceptions\SmsSendException;

/**
 * BulkSMSBD — https://bulksmsbd.net
 * POST /api/smsapi (api_key, senderid, number, message) for SMS;
 * GET /api/balance.php?api_key= for balance.
 */
class BulkSmsBdDriver extends AbstractSmsDriver
{
    public function key(): string
    {
        return 'bulksmsbd';
    }

    public function send(SmsMessage $message): SmsResult
    {
        $this->requireConfigured(['api_key']);

        $response = $this->httpSend(fn () => $this->http()->asForm()->post('/smsapi', [
            'api_key' => $this->config['api_key'],
            'senderid' => $message->senderId ?? ($this->config['sender_id'] ?? 'NothiBazr'),
            'number' => $this->normalizeBdNumber($message->to),
            'message' => $message->body,
        ]));

        $data = $response->json() ?? [];
        // BulkSMSBD returns {"status":"SUCCESS","message_id":"..."} on success.
        $ok = strtoupper((string) ($data['status'] ?? '')) === 'SUCCESS'
            || $response->successful() && str_contains(strtolower((string) $response->body()), 'success');

        if (! $ok) {
            throw new SmsSendException(
                'BulkSMSBD send failed: '.($data['error_text'] ?? $data['message'] ?? $response->status())
            );
        }

        return new SmsResult(
            success: true,
            providerMessageId: isset($data['message_id']) ? (string) $data['message_id'] : null,
            raw: is_array($data) ? $data : ['body' => substr((string) $response->body(), 0, 500)],
        );
    }

    public function balance(): ?int
    {
        $this->requireConfigured(['api_key']);

        $response = $this->httpSend(fn () => $this->http()->get('/balance.php', [
            'api_key' => $this->config['api_key'],
        ]));

        $data = $response->json() ?? [];
        $balance = $data['balance'] ?? $data['sms_balance'] ?? null;

        return is_numeric($balance) ? (int) $balance : null;
    }
}
