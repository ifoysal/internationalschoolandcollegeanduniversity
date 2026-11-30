<?php

namespace App\Services\Payments\DTO;

final readonly class RefundResult
{
    public function __construct(
        public bool $success,
        public ?string $gatewayRefundId = null,
        public ?string $failureReason = null,
        public array $raw = [],
    ) {}
}
