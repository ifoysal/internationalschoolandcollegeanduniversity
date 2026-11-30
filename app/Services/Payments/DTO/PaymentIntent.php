<?php

namespace App\Services\Payments\DTO;

/**
 * What the domain wants to charge. Amounts are integer poisha — drivers
 * convert to the gateway's expected unit internally.
 */
final readonly class PaymentIntent
{
    public function __construct(
        public string $transactionId,
        public int $amountPoisha,
        public string $currency,
        public string $description,
        public ?string $customerName = null,
        public ?string $customerPhone = null,
        public ?string $customerEmail = null,
        public array $metadata = [],
    ) {}

    /** Gateway-facing decimal amount (e.g. "1250.00" BDT). */
    public function gatewayAmount(): string
    {
        return number_format($this->amountPoisha / 100, 2, '.', '');
    }
}
