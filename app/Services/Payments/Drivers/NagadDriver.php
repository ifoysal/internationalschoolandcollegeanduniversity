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
use Illuminate\Support\Facades\Http;

/**
 * Nagad digital payment — merchant onboarding required.
 * Flow: initialize (RSA-encrypted order) → complete (returns callBackUrl)
 * → callback/verify server-to-server.
 * Docs: https://developer.mynagad.com/
 *
 * NOTE: Nagad requires the merchant private key + PG public key issued at
 * onboarding. The RSA signing helpers below follow their published spec;
 * validate against the sandbox before going live.
 */
class NagadDriver extends AbstractPaymentDriver
{
    public function key(): string
    {
        return 'nagad';
    }

    public function initiate(PaymentIntent $intent): PaymentSession
    {
        $this->requireConfigured(['merchant_id', 'merchant_number', 'merchant_private_key', 'pg_public_key']);

        $orderId = 'ORD-'.strtoupper(substr($intent->transactionId, -12));
        $challenge = bin2hex(random_bytes(16));

        $initialize = $this->send(fn () => Http::asJson()->timeout(20)->post(
            $this->baseUrl()."/checkout/initialize/{$this->config['merchant_id']}/{$orderId}",
            $this->signedBody([
                'accountNumber' => $this->config['merchant_number'],
                'dateTime' => now()->format('Y-m-d H:i:s O'),
                'sensitiveData' => $this->encryptSensitiveData($intent, $orderId),
                'signature' => $this->signature(['accountNumber' => $this->config['merchant_number']]),
                'challenge' => $challenge,
            ])
        ));

        $data = $this->json($initialize);

        if (($data['status'] ?? null) !== 'Success') {
            throw new PaymentInitializationException(
                'Nagad initialize failed: '.($data['reason'] ?? $initialize->status())
            );
        }

        // Complete the order — returns the hosted payment URL.
        $complete = $this->send(fn () => Http::asJson()->timeout(20)->post(
            $this->baseUrl()."/checkout/complete/{$this->config['merchant_id']}/{$orderId}",
            $this->signedBody([
                'referenceNo' => $orderId,
                'merchantId' => $this->config['merchant_id'],
                'datetime' => now()->format('Y-m-d H:i:s O'),
                'challenge' => $challenge,
                'orderId' => $orderId,
                'signature' => $this->signature(['orderId' => $orderId]),
            ])
        ));

        $completeData = $this->json($complete);

        if (($completeData['status'] ?? null) !== 'Success' || empty($completeData['callBackUrl'])) {
            throw new PaymentInitializationException(
                'Nagad complete failed: '.($completeData['reason'] ?? $complete->status())
            );
        }

        return new PaymentSession(
            redirectUrl: $completeData['callBackUrl'],
            gatewayPaymentId: $orderId,
            instructions: ['order_id' => $orderId, 'payment_ref_id' => $data['paymentReferenceId'] ?? null],
            raw: $completeData,
        );
    }

    public function verify(string $gatewayPaymentId, array $payload = []): PaymentVerification
    {
        $this->requireConfigured(['merchant_id', 'merchant_number', 'merchant_private_key', 'pg_public_key']);

        $orderId = $payload['orderId'] ?? $gatewayPaymentId;

        $response = $this->send(fn () => Http::asJson()->timeout(20)->get(
            $this->baseUrl()."/verify/payment/{$this->config['merchant_id']}/{$orderId}"
        ));

        $data = $this->json($response);
        $paid = ($data['status'] ?? null) === 'Success'
            && ($data['paymentStatus'] ?? null) === 'Success';

        return $this->verification(
            paid: $paid,
            paymentId: $orderId,
            txnId: $data['issuerPaymentDateTime'] ?? $data['trxId'] ?? null,
            amount: isset($data['amount']) ? $this->toPoisha($data['amount']) : null,
            currency: 'BDT',
            reason: $paid ? null : ($data['reason'] ?? $data['paymentStatus'] ?? 'unverified'),
            raw: $data,
        );
    }

    public function status(string $gatewayPaymentId): PaymentVerification
    {
        return $this->verify($gatewayPaymentId);
    }

    public function refund(PaymentTransaction $transaction, int $amountPoisha, string $reason): RefundResult
    {
        // Nagad refunds go through merchant dashboard / support API — no
        // public refund endpoint; raise for manual processing.
        throw new PaymentRefundException('Nagad does not expose a public refund API; process manually.');
    }

    public function cancel(PaymentTransaction $transaction): PaymentVerification
    {
        return $this->verification(false, $transaction->gateway_payment_id, reason: 'cancelled_locally');
    }

    public function handleCallback(Request $request): PaymentVerification
    {
        $orderId = $request->input('orderId') ?? $request->input('order_id');
        if (! $orderId) {
            throw new InvalidPaymentCallbackException('Missing orderId.');
        }

        return $this->verify($orderId, $request->all());
    }

    private function sensitivePayload(PaymentIntent $intent, string $orderId): string
    {
        return json_encode([
            'merchantId' => $this->config['merchant_id'],
            'orderId' => $orderId,
            'currencyCode' => $intent->currency,
            'amount' => (float) $intent->gatewayAmount(),
            'merchantCallbackURL' => $this->callbackUrl(),
            'additionalMerchantInfo' => $intent->description,
        ]);
    }

    private function encryptSensitiveData(PaymentIntent $intent, string $orderId): string
    {
        $payload = $this->sensitivePayload($intent, $orderId);
        $publicKey = openssl_pkey_get_public($this->pemKey($this->config['pg_public_key']));
        if (! $publicKey) {
            throw new PaymentInitializationException('Invalid Nagad PG public key.');
        }
        openssl_public_encrypt($payload, $encrypted, $publicKey, OPENSSL_PKCS1_PADDING);

        return base64_encode($encrypted);
    }

    private function signature(array $data): string
    {
        $message = json_encode($data);
        $privateKey = openssl_pkey_get_private($this->pemKey($this->config['merchant_private_key']));
        if (! $privateKey) {
            throw new PaymentInitializationException('Invalid Nagad merchant private key.');
        }
        openssl_sign($message, $signature, $privateKey, OPENSSL_ALGO_SHA256);

        return base64_encode($signature);
    }

    private function signedBody(array $body): array
    {
        return $body;
    }

    private function pemKey(string $key): string
    {
        if (str_contains($key, 'BEGIN')) {
            return $key;
        }

        return "-----BEGIN PRIVATE KEY-----\n".wordwrap($key, 64, "\n", true)."\n-----END PRIVATE KEY-----";
    }
}
