<?php

namespace App\Services\Payments\Drivers;

use App\Models\PaymentTransaction;
use App\Services\Payments\DTO\PaymentIntent;
use App\Services\Payments\DTO\PaymentSession;
use App\Services\Payments\DTO\PaymentVerification;
use App\Services\Payments\DTO\RefundResult;
use App\Services\Payments\Exceptions\InvalidPaymentCallbackException;
use App\Services\Payments\Exceptions\InvalidPaymentSignatureException;
use App\Services\Payments\Exceptions\PaymentAuthenticationException;
use App\Services\Payments\Exceptions\PaymentInitializationException;
use App\Services\Payments\Exceptions\PaymentRefundException;
use Illuminate\Http\Request;

/**
 * bKash tokenized checkout (v1.1).
 * Flow: grant token → create payment → execute (returns bkashURL) →
 * payer completes on bKash → callback → verify via payment/status.
 * Docs: https://developer.bka.sh/docs/bkash-payment-v2
 */
class BkashDriver extends AbstractPaymentDriver
{
    private ?string $token = null;

    public function key(): string
    {
        return 'bkash';
    }

    public function initiate(PaymentIntent $intent): PaymentSession
    {
        $this->requireConfigured(['app_key', 'app_secret', 'username', 'password']);

        $create = $this->send(fn () => $this->http()
            ->withToken($this->accessToken())
            ->post('/tokenized/checkout/create', [
                'mode' => '0011', // cash
                'amount' => $intent->gatewayAmount(),
                'currency' => $intent->currency,
                'intent' => 'sale',
                'merchantInvoiceNumber' => $intent->transactionId,
            ]));

        $data = $this->json($create);
        $paymentId = $data['paymentID'] ?? null;

        if (! $paymentId || ($data['statusCode'] ?? null) !== '0000') {
            throw new PaymentInitializationException(
                'bKash create failed: '.($data['statusMessage'] ?? $create->status())
            );
        }

        $execute = $this->send(fn () => $this->jsonRequest()
            ->withToken($this->accessToken())
            ->post('/tokenized/checkout/execute', [
                'paymentID' => $paymentId,
                'merchantInvoiceNumber' => $intent->transactionId,
                'callbackURL' => $this->callbackUrl(),
            ]));

        $exec = $this->json($execute);
        $bkashUrl = $exec['bkashURL'] ?? null;

        if (! $bkashUrl) {
            throw new PaymentInitializationException(
                'bKash execute failed: '.($exec['statusMessage'] ?? $execute->status())
            );
        }

        return new PaymentSession(
            redirectUrl: $bkashUrl,
            gatewayPaymentId: $paymentId,
            instructions: ['paymentID' => $paymentId],
            raw: $exec,
        );
    }

    public function verify(string $gatewayPaymentId, array $payload = []): PaymentVerification
    {
        $paymentId = $payload['paymentID'] ?? $gatewayPaymentId;
        $this->requireConfigured(['app_key', 'app_secret', 'username', 'password']);

        $response = $this->send(fn () => $this->http()
            ->withToken($this->accessToken())
            ->get("/tokenized/checkout/payment/status/{$paymentId}"));

        $data = $this->json($response);
        $txnStatus = strtoupper((string) ($data['transactionStatus'] ?? ''));
        $paid = $txnStatus === 'COMPLETED';

        return $this->verification(
            paid: $paid,
            paymentId: $data['paymentID'] ?? $paymentId,
            txnId: $data['trxID'] ?? null,
            amount: isset($data['amount']) ? $this->toPoisha($data['amount']) : null,
            currency: $data['currency'] ?? null,
            reason: $paid ? null : ($txnStatus ?: ($data['statusMessage'] ?? 'unverified')),
            raw: $data,
        );
    }

    public function status(string $gatewayPaymentId): PaymentVerification
    {
        return $this->verify($gatewayPaymentId);
    }

    public function refund(PaymentTransaction $transaction, int $amountPoisha, string $reason): RefundResult
    {
        $this->requireConfigured(['app_key', 'app_secret', 'username', 'password']);

        $response = $this->send(fn () => $this->jsonRequest()
            ->withToken($this->accessToken())
            ->post('/tokenized/checkout/refund', [
                'paymentID' => $transaction->gateway_payment_id,
                'amount' => $this->toDecimal($amountPoisha),
                'reason' => $reason,
                'reference1' => $transaction->id,
            ]));

        $data = $this->json($response);
        $ok = ($data['statusCode'] ?? null) === '0000';

        if (! $ok) {
            throw new PaymentRefundException('bKash refund failed: '.($data['statusMessage'] ?? 'unknown'));
        }

        return new RefundResult(true, $data['refundTrxID'] ?? null, raw: $data);
    }

    public function cancel(PaymentTransaction $transaction): PaymentVerification
    {
        return $this->verification(false, $transaction->gateway_payment_id, reason: 'cancelled_locally');
    }

    public function handleCallback(Request $request): PaymentVerification
    {
        $paymentId = $request->input('paymentID');
        if (! $paymentId) {
            throw new InvalidPaymentCallbackException('Missing paymentID.');
        }

        $status = strtolower((string) $request->input('status'));
        if ($status !== 'success') {
            return $this->verification(false, $paymentId, reason: 'callback_'.$status);
        }

        // Callback only carries paymentID — always verify server-to-server.
        return $this->verify($paymentId, ['paymentID' => $paymentId]);
    }

    private function accessToken(): string
    {
        if ($this->token) {
            return $this->token;
        }

        $response = $this->send(fn () => $this->http()->withBasicAuth(
            $this->config['app_key'].':'.$this->config['app_secret'],
            ''
        )->post('/token/grant', [
            'app_key' => $this->config['app_key'],
            'app_secret' => $this->config['app_secret'],
        ]));

        $data = $this->json($response);
        $token = $data['id_token'] ?? null;

        if (! $token) {
            throw new PaymentAuthenticationException('bKash token grant failed.');
        }

        return $this->token = $token;
    }

    private function jsonRequest(): \Illuminate\Http\Client\PendingRequest
    {
        return $this->http()->asJson();
    }
}
