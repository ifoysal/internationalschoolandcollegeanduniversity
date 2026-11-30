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
 * UddoktaPay — checkout v2.
 * POST /checkout/v2/create returns a payment_url; verify via
 * GET /checkout/v2/verify/{invoice_number}. Auth uses the store's
 * RT- credential sent as the `invoice_number`-scoped API key header.
 * Docs: https://docs.uddoktapay.com/
 */
class UddoktapayDriver extends AbstractPaymentDriver
{
    public function key(): string
    {
        return 'uddoktapay';
    }

    public function initiate(PaymentIntent $intent): PaymentSession
    {
        $this->requireConfigured(['api_key']);

        $response = $this->send(fn () => $this->authenticated()
            ->post('/checkout/v2/create', [
                'full_name' => $intent->customerName ?? 'Customer',
                'email' => $intent->customerEmail ?? 'customer@example.com',
                'phone_number' => $intent->customerPhone ?? '01700000000',
                'amount' => (float) $intent->gatewayAmount(),
                'callback_url' => $this->callbackUrl(),
                'return_url' => $this->callbackUrl(),
                'reference' => $intent->transactionId,
                'metadata' => $intent->metadata,
            ]));

        $data = $this->json($response);

        if (empty($data['payment_url'])) {
            throw new PaymentInitializationException(
                'UddoktaPay initiation failed: '.($data['message'] ?? $response->status())
            );
        }

        return new PaymentSession(
            redirectUrl: $data['payment_url'],
            gatewayPaymentId: $data['invoice_number'] ?? $data['invoice_id'] ?? null,
            instructions: ['invoice_number' => $data['invoice_number'] ?? null],
            raw: $data,
        );
    }

    public function verify(string $gatewayPaymentId, array $payload = []): PaymentVerification
    {
        $this->requireConfigured(['api_key']);

        $invoice = $payload['invoice_number'] ?? $gatewayPaymentId;

        $response = $this->send(fn () => $this->authenticated()
            ->get("/checkout/v2/verify/{$invoice}"));

        $data = $this->json($response);
        $status = strtolower((string) ($data['status'] ?? ''));
        $paid = in_array($status, ['success', 'completed', 'paid'], true);

        return $this->verification(
            paid: $paid,
            paymentId: (string) ($data['invoice_number'] ?? $invoice),
            txnId: $data['trx_id'] ?? $data['transaction_id'] ?? null,
            amount: isset($data['amount']) ? $this->toPoisha($data['amount']) : null,
            currency: 'BDT',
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
        $this->requireConfigured(['api_key']);

        $invoice = $transaction->gateway_payment_id;
        abort_unless($invoice, 422, 'Transaction has no UddoktaPay invoice number.');

        $response = $this->send(fn () => $this->authenticated()
            ->post("/checkout/v2/refund/{$invoice}", [
                'amount' => (float) $this->toDecimal($amountPoisha),
                'reason' => $reason,
            ]));

        $data = $this->json($response);
        $ok = in_array(strtolower((string) ($data['status'] ?? '')), ['success', 'refunded', 'completed'], true);

        if (! $ok) {
            throw new PaymentRefundException('UddoktaPay refund failed: '.($data['message'] ?? 'unknown'));
        }

        return new RefundResult(true, $data['refund_id'] ?? null, raw: $data);
    }

    public function cancel(PaymentTransaction $transaction): PaymentVerification
    {
        return $this->verification(false, $transaction->gateway_payment_id, reason: 'cancelled_locally');
    }

    public function handleCallback(Request $request): PaymentVerification
    {
        $invoice = $request->input('invoice_number') ?? $request->input('invoice_id');
        if (! $invoice) {
            throw new InvalidPaymentCallbackException('Missing invoice number.');
        }

        return $this->verify((string) $invoice, $request->all());
    }

    private function authenticated(): \Illuminate\Http\Client\PendingRequest
    {
        return $this->http()->asJson()->withToken((string) $this->config['api_key']);
    }
}
