<?php

namespace App\Services\Sms\DTO;

final readonly class OtpRequest
{
    public function __construct(
        public string $to,
        public string $code,
        public ?string $reference = null,
    ) {}
}
