<?php

namespace App\Services\Payments\Contracts;

use App\Models\PaymentTransaction;
use App\Services\Payments\DTO\PaymentIntent;
use App\Services\Payments\DTO\PaymentSession;
use App\Services\Payments\DTO\PaymentVerification;
use App\Services\Payments\DTO\RefundResult;
use Illuminate\Http\Request;

/**
 * Strategy contract implemented by every payment gateway driver.
 * Drivers must never touch domain models — they only speak HTTP to the
 * gateway and return DTOs. PaymentService owns persistence.
 */
interface PaymentGateway
{
    /** Machine key matching config/payment.php gateways.{key}. */
    public function key(): string;

    /** Human label for UI. */
    public function label(): string;

    /**
     * Create a payable session on the gateway (hosted checkout, tokenised
     * checkout, or direct API payment depending on the provider).
     */
    public function initiate(PaymentIntent $intent): PaymentSession;

    /**
     * Verify a payment server-to-server after a callback or on demand.
     * Must throw InvalidPaymentSignatureException on tampered payloads.
     */
    public function verify(string $gatewayPaymentId, array $payload = []): PaymentVerification;

    /** Current remote status of a gateway payment. */
    public function status(string $gatewayPaymentId): PaymentVerification;

    /** Refund (fully or partially) a completed gateway payment. */
    public function refund(PaymentTransaction $transaction, int $amountPoisha, string $reason): RefundResult;

    /** Cancel an unpaid gateway session. */
    public function cancel(PaymentTransaction $transaction): PaymentVerification;

    /**
     * Parse + validate an inbound callback/webhook request.
     * Returns the verified payment details or throws on invalid signature.
     */
    public function handleCallback(Request $request): PaymentVerification;
}
