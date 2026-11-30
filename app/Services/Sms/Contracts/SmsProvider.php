<?php

namespace App\Services\Sms\Contracts;

use App\Services\Sms\DTO\OtpRequest;
use App\Services\Sms\DTO\SmsMessage;
use App\Services\Sms\DTO\SmsResult;

/**
 * Strategy contract for SMS providers. Business logic only ever sees this
 * interface — swapping BULKSMSBD_API_KEY/ALPHASMS_API_KEY or SMS_PROVIDER
 * never changes callers.
 */
interface SmsProvider
{
    public function key(): string;

    public function label(): string;

    public function send(SmsMessage $message): SmsResult;

    /** Send an OTP text message; providers may use a dedicated OTP route. */
    public function sendOtp(OtpRequest $otp): SmsResult;

    /** Remaining SMS credit/balance reported by the provider, if any. */
    public function balance(): ?int;
}
