<?php

namespace App\Services\Sms\Drivers;

use App\Services\Sms\Contracts\SmsProvider;
use App\Services\Sms\DTO\OtpRequest;
use App\Services\Sms\DTO\SmsMessage;
use App\Services\Sms\DTO\SmsResult;
use App\Services\Sms\Exceptions\SmsProviderException;
use App\Services\Sms\Exceptions\SmsSendException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/**
 * Shared plumbing for SMS drivers: config, HTTP timeout wrapper.
 */
abstract class AbstractSmsDriver implements SmsProvider
{
    /** @var array<string, mixed> */
    protected array $config;

    public function __construct()
    {
        $this->config = (array) config("sms.providers.{$this->key()}", []);
    }

    public function label(): string
    {
        return (string) ($this->config['label'] ?? $this->key());
    }

    protected function http(): PendingRequest
    {
        return Http::baseUrl((string) ($this->config['base_url'] ?? ''))
            ->timeout((int) config('sms.http_timeout', 15))
            ->acceptJson();
    }

    /** @throws SmsProviderException */
    /** @param callable(): \Illuminate\Http\Client\Response $call */
    protected function httpSend(callable $call): \Illuminate\Http\Client\Response
    {
        try {
            return $call();
        } catch (ConnectionException $e) {
            throw new SmsProviderException($e->getMessage(), previous: $e);
        }
    }

    protected function requireConfigured(array $keys): void
    {
        foreach ($keys as $key) {
            if (blank($this->config[$key] ?? null)) {
                throw new SmsSendException("SMS provider '{$this->key()}' is not configured (missing {$key}).");
            }
        }
    }

    /** Normalise BD phone numbers to 01XXXXXXXXX. */
    protected function normalizeBdNumber(string $to): string
    {
        $digits = preg_replace('/\D/', '', $to);
        if (str_starts_with($digits, '880')) {
            $digits = '0'.substr($digits, 3);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '0'.$digits;
        }

        return $digits;
    }

    public function sendOtp(OtpRequest $otp): SmsResult
    {
        return $this->send(new SmsMessage($otp->to, $this->otpBody($otp->code), $otp->reference));
    }

    protected function otpBody(string $code): string
    {
        return "Your verification code is {$code}. It expires in 10 minutes. Do not share it with anyone.";
    }
}
