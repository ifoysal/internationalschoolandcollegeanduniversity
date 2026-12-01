<?php

namespace App\Services\Sms\DTO;

final readonly class SmsMessage
{
    public function __construct(
        public string $to,
        public string $body,
        public ?string $reference = null,
        public ?string $senderId = null,
    ) {}
}
