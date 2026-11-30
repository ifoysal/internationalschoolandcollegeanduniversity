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
 * aamarPay — hosted checkout very similar to SSLCommerz.
 * tran_init returns a payment_url; verify via tran_details.
 * Docs: https://docs.aamarpay.com/
 */
class AamarpayDriver extends AbstractPaymentDriver
{
    public function key(): string
    {
        return 'aamarpay';
    }

    public function initiate(PaymentIntent $intent): PaymentSession
    {
        $this->requireConfigured(['store_id', 'signature_key']);

        $response = $this->send(fn () => $this->http()
            ->asJson()
            ->post('/api/v1/tran_init', [
                'store_id' => $this->config['store_id'],
                'signature_key' => $this->config['signature_key'],
                'date_time' => now()->format('Y-m-d H:i:s'),
                'amount' => (float) $intent->gatewayAmount(),
                'currency' => $intent->currency,
                'tran_id' => $intent->transactionId,
                'success_url' => $this->config['success_url'] ?? $this->callbackUrl(),
                'fail_url' => $this->config['fail_url'] ?? $this->callbackUrl(),
                'cancel_url' => $this->config['cancel_url'] ?? $this->callbackUrl(),
                'cus_name' => $intent->customerName ?? 'Customer',
                'cus_email' => $intent->customerEmail ?? 'customer@example.com',
                'cus_phone' => $intent->customerPhone ?? '01700000000',
                'shipping_method' => 'NO',
                'product_name' => $intent->description,
                'product_category' => 'education',
                'product_profile' => 'non-physical-goods',
            ]));

        $data = $this->json($response);

        if (($data['status'] ?? null) !== 'SUCCESS' || empty($data['payment_url'])) {
            throw new PaymentInitializationException(
                'aamarPay initiation failed: '.($data['failedreason'] ?? $response->status())
            );
        }

        return new PaymentSession(
            redirectUrl: $data['payment_url'],
            gatewayPaymentId: $data['paymentID'] ?? null,
            instructions: ['paymentID' => $data['paymentID'] ?? null],
            raw: $data,
        );
    }

    public function verify(string $gatewayPaymentId, array $payload = []): PaymentVerification
    {
        $this->requireConfigured(['store_id', 'signature_key']);

        $paymentId = $payload['paymentID'] ?? $gatewayPaymentId;

        $response = $this->send(fn () => $this->http()->get(
            "/api/v1/tran_details/{$this->config['store_id']}/{$this->config['signature_key']}/{$paymentId}"
        ));

        $data = $this->json($response);
        $payStatus = strtoupper((string) ($data['pay_status'] ?? $data['status'] ?? ''));
        $paid = in_array($payStatus, ['FULLPAID', 'SUCCESS', 'VALID'], true);

        return $this->verification(
            paid: $paid,
            paymentId: $data['paymentID'] ?? $paymentId,
            txnId: $data['bank_tran_id'] ?? $data['sessionkey'] ?? null,
            amount: isset($data['amount']) ? $this->toPoisha($data['amount']) : null,
            currency: $data['currency'] ?? null,
            reason: $paid ? null : $payStatus,
            raw: $data,
        );
    }

    public function status(string $gatewayPaymentId): PaymentVerification
    {
        return $this->verify($gatewayPaymentId);
    }

    public function refund(PaymentTransaction $transaction, int $amountPoisha, string $reason): RefundResult
    {
        $this->requireConfigured(['store_id', 'signature_key']);

        $paymentId = $transaction->gateway_payment_id;
        abort_unless($paymentId, 422, 'Transaction has no aamarPay paymentID.');

        $response = $this->send(fn () => $this->http()->asJson()->post('/api/v1/refund', [
            'store_id' => $this->config['store_id'],
            'signature_key' => $this->config['signature_key'],
            'payment_id' => $paymentId,
            'amount' => (float) $this->toDecimal($amountPoisha),
            'refund_remarks' => $reason,
        ]));

        $data = $this->json($response);
        $ok = ($data['status'] ?? '') === 'SUCCESS';

        if (! $ok) {
            throw new PaymentRefundException('aamarPay refund failed: '.($data['failedreason'] ?? 'unknown'));
        }

        return new RefundResult(true, $data['refund_ref_id'] ?? null, raw: $data);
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

        return $this->verify($paymentId, $request->all());
    }
}
