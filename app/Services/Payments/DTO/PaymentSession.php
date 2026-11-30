<?php

namespace App\Services\Payments\DTO;

/**
 * Result of initiate(): how the payer completes the payment.
 * redirectUrl is set for hosted-checkout gateways; instructions carry
 * any extra data the frontend/driver needs (e.g. bKash paymentID).
 */
final readonly class PaymentSession
{
    public function __construct(
        public ?string $redirectUrl,
        public ?string $gatewayPaymentId,
        public array $instructions = [],
        public array $raw = [],
    ) {}
}
