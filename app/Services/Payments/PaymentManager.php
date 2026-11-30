<?php

namespace App\Services\Payments;

use App\Models\PaymentTransaction;
use App\Services\Payments\DTO\RefundResult;
use Illuminate\Http\Request;

/**
 * Facade-style manager exposing the payment API to controllers.
 * All work is delegated to PaymentService; this exists so callers depend
 * on a stable entry point if orchestration later spans multiple services.
 */
class PaymentManager
{
    public function __construct(private PaymentService $service = new PaymentService) {}

    public function availableGateways(): array
    {
        return PaymentFactory::available();
    }

    public function enabledGateways(): array
    {
        return PaymentFactory::enabledKeys();
    }

    public function gatewayLabel(string $key): string
    {
        return PaymentFactory::make($key)->label();
    }

    public function initiate(string $gateway, int $amountPoisha, string $institutionId, ?\Illuminate\Database\Eloquent\Model $payable = null, array $meta = [], ?string $idempotencyKey = null, ?string $campusId = null): PaymentTransaction
    {
        return $this->service->initiate($gateway, $amountPoisha, $institutionId, $payable, $meta, $idempotencyKey, $campusId);
    }

    public function handleCallback(string $gateway, Request $request): PaymentTransaction
    {
        return $this->service->handleCallback($gateway, $request);
    }

    public function verify(PaymentTransaction $transaction): PaymentTransaction
    {
        return $this->service->verify($transaction);
    }

    public function refund(PaymentTransaction $transaction, int $amountPoisha, string $reason, ?string $userId = null): RefundResult
    {
        return $this->service->refund($transaction, $amountPoisha, $reason, $userId);
    }

    public function cancel(PaymentTransaction $transaction): PaymentTransaction
    {
        return $this->service->cancel($transaction);
    }

    public function find(string $id): ?PaymentTransaction
    {
        return $this->service->transaction($id);
    }
}
