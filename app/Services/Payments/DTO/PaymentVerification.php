<?php

namespace App\Services\Payments\DTO;

/**
 * Normalised outcome of verify()/status()/handleCallback().
 * `paid` is only true when the gateway confirms success AND the amount
 * matches the expected transaction amount (checked by PaymentService).
 */
final readonly class PaymentVerification
{
    public function __construct(
        public bool $paid,
        public ?string $gatewayPaymentId = null,
        public ?string $gatewayTransactionId = null,
        public ?int $amountPoisha = null,
        public ?string $currency = null,
        public ?string $failureReason = null,
        public array $raw = [],
    ) {}
}
