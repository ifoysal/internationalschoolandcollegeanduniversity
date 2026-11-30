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
 * ZiniPay — invoice-based checkout.
 * POST /invoices creates a payable invoice URL; GET /invoices/{id} verifies.
 * Auth via public-key / secret-key headers.
 * Docs: https://docs.zinipay.com.bd/
 */
class ZinipayDriver extends AbstractPaymentDriver
{
    public function key(): string
    {
        return 'zinipay';
    }

    public function initiate(PaymentIntent $intent): PaymentSession
    {
        $this->requireConfigured(['public_key', 'secret_key']);

        $response = $this->send(fn () => $this->authenticated()
            ->post('/invoices', [
                'amount' => (float) $intent->gatewayAmount(),
                'reference' => $intent->transactionId,
                'description' => $intent->description,
                'customer' => [
                    'name' => $intent->customerName,
                    'phone' => $intent->customerPhone,
                    'email' => $intent->customerEmail,
                ],
                'callback_url' => $this->callbackUrl(),
                'metadata' => $intent->metadata,
            ]));

        $data = $this->json($response);

        if (empty($data['invoice_url']) && empty($data['payment_url'])) {
            throw new PaymentInitializationException(
                'ZiniPay initiation failed: '.($data['message'] ?? $response->status())
            );
        }

        return new PaymentSession(
            redirectUrl: $data['invoice_url'] ?? $data['payment_url'],
            gatewayPaymentId: $data['invoice_id'] ?? $data['id'] ?? null,
            instructions: ['invoice_id' => $data['invoice_id'] ?? null],
            raw: $data,
        );
    }

    public function verify(string $gatewayPaymentId, array $payload = []): PaymentVerification
    {
        $this->requireConfigured(['public_key', 'secret_key']);

        $invoiceId = $payload['invoice_id'] ?? $payload['id'] ?? $gatewayPaymentId;

        $response = $this->send(fn () => $this->authenticated()->get("/invoices/{$invoiceId}"));
        $data = $this->json($response);

        $status = strtolower((string) ($data['status'] ?? ''));
        $paid = in_array($status, ['paid', 'completed', 'success'], true);

        return $this->verification(
            paid: $paid,
            paymentId: (string) ($data['id'] ?? $data['invoice_id'] ?? $invoiceId),
            txnId: $data['transaction_id'] ?? $data['payment_id'] ?? null,
            amount: isset($data['amount']) ? $this->toPoisha($data['amount']) : null,
            currency: $data['currency'] ?? null,
            reason: $paid ? null : $status,
            raw: $data,
        );
    }

    public function status(string $gatewayPaymentId): PaymentVerification
    {
        return $this->verify($gatewayPaymentId);
    }

    public function refund(PaymentTransaction $transaction, int $amountPoisha, string $reason): RefundResult
    {
        $this->requireConfigured(['public_key', 'secret_key']);

        $invoiceId = $transaction->gateway_payment_id;
        abort_unless($invoiceId, 422, 'Transaction has no ZiniPay invoice id.');

        $response = $this->send(fn () => $this->authenticated()
            ->post("/invoices/{$invoiceId}/refund", [
                'amount' => (float) $this->toDecimal($amountPoisha),
                'reason' => $reason,
            ]));

        $data = $this->json($response);
        $ok = in_array(strtolower((string) ($data['status'] ?? '')), ['success', 'refunded', 'completed'], true);

        if (! $ok) {
            throw new PaymentRefundException('ZiniPay refund failed: '.($data['message'] ?? 'unknown'));
        }

        return new RefundResult(true, $data['refund_id'] ?? null, raw: $data);
    }

    public function cancel(PaymentTransaction $transaction): PaymentVerification
    {
        $invoiceId = $transaction->gateway_payment_id;

        if ($invoiceId) {
            $this->send(fn () => $this->authenticated()->post("/invoices/{$invoiceId}/cancel"));
        }

        return $this->verification(false, $invoiceId, reason: 'cancelled');
    }

    public function handleCallback(Request $request): PaymentVerification
    {
        $invoiceId = $request->input('invoice_id') ?? $request->input('id');
        if (! $invoiceId) {
            throw new InvalidPaymentCallbackException('Missing invoice id.');
        }

        // Verify the callback signature when the gateway sends one.
        $signature = $request->header('X-Zinipay-Signature') ?? $request->input('signature');
        if ($signature && ! $this->validSignature($request->except(['signature']), (string) $signature)) {
            throw new InvalidPaymentCallbackException('Invalid ZiniPay signature.');
        }

        return $this->verify((string) $invoiceId, $request->all());
    }

    private function authenticated(): \Illuminate\Http\Client\PendingRequest
    {
        return $this->http()->asJson()->withHeaders([
            'public-key' => $this->config['public_key'],
            'secret-key' => $this->config['secret_key'],
        ]);
    }

    private function validSignature(array $payload, string $signature): bool
    {
        ksort($payload);

        return hash_equals(
            hash_hmac('sha256', http_build_query($payload), (string) $this->config['secret_key']),
            $signature
        );
    }
}
