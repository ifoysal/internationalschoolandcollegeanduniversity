<?php

namespace App\Services\Sms\DTO;

final readonly class SmsResult
{
    public function __construct(
        public bool $success,
        public ?string $providerMessageId = null,
        public ?string $error = null,
        public array $raw = [],
    ) {}
}
