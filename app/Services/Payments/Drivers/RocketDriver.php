<?php

namespace App\Services\Payments\Drivers;

use App\Models\PaymentTransaction;
use App\Services\Payments\DTO\PaymentIntent;
use App\Services\Payments\DTO\PaymentSession;
use App\Services\Payments\DTO\PaymentVerification;
use App\Services\Payments\DTO\RefundResult;
use App\Services\Payments\Exceptions\InvalidPaymentCallbackException;
use App\Services\Payments\Exceptions\PaymentInitializationException;
use App\Services\Payments\Exceptions\PaymentRefundException;
use Illuminate\Http\Request;

/**
 * Rocket (DBBL) — merchant API is partner-onboarded; endpoint paths are
 * configurable so deployments can match the contract issued to them.
 * Requests are authenticated with X-Api-Key / X-Api-Secret headers and an
 * HMAC-SHA256 signature over the canonical payload.
 */
class RocketDriver extends AbstractPaymentDriver
{
    public function key(): string
    {
        return 'rocket';
    }

    private function paths(): array
    {
        return [
            'initiate' => $this->config['initiate_path'] ?? '/payments/initiate',
            'verify' => $this->config['verify_path'] ?? '/payments/verify/{id}',
            'refund' => $this->config['refund_path'] ?? '/payments/refund',
        ];
    }

    public function initiate(PaymentIntent $intent): PaymentSession
    {
        $this->requireConfigured(['merchant_id', 'api_key', 'api_secret']);

        $body = [
            'merchant_id' => $this->config['merchant_id'],
            'order_id' => $intent->transactionId,
            'amount' => (float) $intent->gatewayAmount(),
            'currency' => $intent->currency,
            'description' => $intent->description,
            'callback_url' => $this->callbackUrl(),
            'customer' => [
                'name' => $intent->customerName,
                'phone' => $intent->customerPhone,
                'email' => $intent->customerEmail,
            ],
        ];

        $response = $this->send(fn () => $this->authenticated()
            ->post($this->paths()['initiate'], $body + ['signature' => $this->sign($body)]));

        $data = $this->json($response);

        if (($data['status'] ?? null) !== 'success' && empty($data['payment_url'])) {
            throw new PaymentInitializationException(
                'Rocket initiation failed: '.($data['message'] ?? $response->status())
            );
        }

        return new PaymentSession(
            redirectUrl: $data['payment_url'] ?? $data['redirect_url'] ?? null,
            gatewayPaymentId: $data['payment_id'] ?? $data['txn_id'] ?? null,
            instructions: $data['instructions'] ?? [],
            raw: $data,
        );
    }

    public function verify(string $gatewayPaymentId, array $payload = []): PaymentVerification
    {
        $this->requireConfigured(['merchant_id', 'api_key', 'api_secret']);

        $path = str_replace('{id}', rawurlencode($gatewayPaymentId), $this->paths()['verify']);

        $response = $this->send(fn () => $this->authenticated()->get($path));
        $data = $this->json($response);

        $status = strtolower((string) ($data['status'] ?? ''));
        $paid = in_array($status, ['success', 'completed', 'paid'], true);

        return $this->verification(
            paid: $paid,
            paymentId: $data['payment_id'] ?? $gatewayPaymentId,
            txnId: $data['txn_id'] ?? $data['transaction_id'] ?? null,
            amount: isset($data['amount']) ? $this->toPoisha($data['amount']) : null,
            currency: $data['currency'] ?? null,
            reason: $paid ? null : ($data['message'] ?? $status),
            raw: $data,
        );
    }

    public function status(string $gatewayPaymentId): PaymentVerification
    {
        return $this->verify($gatewayPaymentId);
    }

    public function refund(PaymentTransaction $transaction, int $amountPoisha, string $reason): RefundResult
    {
        $this->requireConfigured(['merchant_id', 'api_key', 'api_secret']);

        $body = [
            'merchant_id' => $this->config['merchant_id'],
            'payment_id' => $transaction->gateway_payment_id,
            'amount' => (float) $this->toDecimal($amountPoisha),
            'reason' => $reason,
        ];

        $response = $this->send(fn () => $this->authenticated()
            ->post($this->paths()['refund'], $body + ['signature' => $this->sign($body)]));

        $data = $this->json($response);
        $ok = in_array(strtolower((string) ($data['status'] ?? '')), ['success', 'accepted'], true);

        if (! $ok) {
            throw new PaymentRefundException('Rocket refund failed: '.($data['message'] ?? 'unknown'));
        }

        return new RefundResult(true, $data['refund_id'] ?? null, raw: $data);
    }

    public function cancel(PaymentTransaction $transaction): PaymentVerification
    {
        return $this->verification(false, $transaction->gateway_payment_id, reason: 'cancelled_locally');
    }

    public function handleCallback(Request $request): PaymentVerification
    {
        $paymentId = $request->input('payment_id') ?? $request->input('txn_id');
        $signature = $request->input('signature');

        if (! $paymentId || ! $this->verifySignature($request->except(['signature']), (string) $signature)) {
            throw new InvalidPaymentCallbackException('Invalid Rocket callback signature.');
        }

        return $this->verify($paymentId, $request->all());
    }

    private function authenticated(): \Illuminate\Http\Client\PendingRequest
    {
        return $this->http()->asJson()
            ->withHeaders([
                'X-Api-Key' => $this->config['api_key'],
                'X-Api-Secret' => $this->config['api_secret'],
            ]);
    }

    private function sign(array $body): string
    {
        ksort($body);

        return hash_hmac('sha256', http_build_query($body), (string) $this->config['api_secret']);
    }

    private function verifySignature(array $payload, string $signature): bool
    {
        $expected = $this->sign($payload);

        return hash_equals($expected, $signature);
    }
}
