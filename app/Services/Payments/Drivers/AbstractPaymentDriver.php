<?php

namespace App\Services\Payments\Drivers;

use App\Services\Payments\Contracts\PaymentGateway;
use App\Services\Payments\DTO\PaymentVerification;
use App\Services\Payments\Exceptions\PaymentAuthenticationException;
use App\Services\Payments\Exceptions\PaymentGatewayTimeoutException;
use App\Services\Payments\Exceptions\PaymentInitializationException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Shared plumbing for gateway drivers: config resolution, base URL by mode,
 * timeout-wrapped HTTP calls and response helpers. Drivers only implement
 * provider-specific request/response mapping.
 */
abstract class AbstractPaymentDriver implements PaymentGateway
{
    /** @var array<string, mixed> */
    protected array $config;

    /**
     * @param  array<string, mixed>|null  $overrides  Per-institution credential
     *         overrides (from payment_gateways.config) merged over env config.
     */
    public function __construct(?array $overrides = null)
    {
        $this->config = array_merge(
            (array) config("payment.gateways.{$this->key()}", []),
            $overrides ?? []
        );
    }

    public function label(): string
    {
        return (string) ($this->config['label'] ?? $this->key());
    }

    public function mode(): string
    {
        return (string) ($this->config['mode'] ?? 'sandbox');
    }

    protected function baseUrl(): string
    {
        $key = $this->mode() === 'production' ? 'production_url' : 'sandbox_url';

        return rtrim((string) ($this->config[$key] ?? ''), '/');
    }

    protected function callbackUrl(): string
    {
        return (string) ($this->config['callback_url'] ?? url("/payments/callback/{$this->key()}"));
    }

    protected function http(): PendingRequest
    {
        return Http::baseUrl($this->baseUrl())
            ->timeout((int) config('payment.http_timeout', 20))
            ->acceptJson();
    }

    /**
     * Execute a gateway HTTP call, converting connection failures into
     * PaymentGatewayTimeoutException. Accepts a closure returning the
     * already-configured PendingRequest call (e.g. fn () => $this->http()->post(...)).
     *
     * @param  callable(): Response  $call
     *
     * @throws PaymentGatewayTimeoutException
     */
    protected function send(callable $call): Response
    {
        try {
            return $call();
        } catch (ConnectionException $e) {
            throw new PaymentGatewayTimeoutException($e->getMessage(), previous: $e);
        }
    }

    protected function requireConfigured(array $keys): void
    {
        foreach ($keys as $key) {
            if (blank($this->config[$key] ?? null)) {
                throw new PaymentInitializationException(
                    "Payment gateway '{$this->key()}' is not configured (missing {$key})."
                );
            }
        }
    }

    protected function requireAuth(array $keys): void
    {
        try {
            $this->requireConfigured($keys);
        } catch (PaymentInitializationException $e) {
            throw new PaymentAuthenticationException($e->getMessage(), previous: $e);
        }
    }

    /** @return array<string, mixed> */
    protected function json(Response $response): array
    {
        return $response->json() ?? [];
    }

    /**
     * Normalise a gateway amount (poisha int) to the gateway's unit.
     * Most BD gateways take decimal BDT; helpers below convert.
     */
    protected function toDecimal(int $poisha): string
    {
        return number_format($poisha / 100, 2, '.', '');
    }

    protected function toPoisha(mixed $amount): ?int
    {
        if (! is_numeric($amount)) {
            return null;
        }

        return (int) round(((float) $amount) * 100);
    }

    protected function verification(bool $paid, ?string $paymentId = null, ?string $txnId = null, ?int $amount = null, ?string $currency = null, ?string $reason = null, array $raw = []): PaymentVerification
    {
        return new PaymentVerification(
            paid: $paid,
            gatewayPaymentId: $paymentId,
            gatewayTransactionId: $txnId,
            amountPoisha: $amount,
            currency: $currency,
            failureReason: $reason,
            raw: $raw,
        );
    }
}
