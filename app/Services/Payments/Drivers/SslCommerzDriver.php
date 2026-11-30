<?php

namespace App\Services\Payments\Drivers;

use App\Models\PaymentTransaction;
use App\Services\Payments\DTO\PaymentIntent;
use App\Services\Payments\DTO\PaymentSession;
use App\Services\Payments\DTO\PaymentVerification;
use App\Services\Payments\DTO\RefundResult;
use App\Services\Payments\Exceptions\InvalidPaymentCallbackException;
use App\Services\Payments\Exceptions\InvalidPaymentSignatureException;
use App\Services\Payments\Exceptions\PaymentInitializationException;
use App\Services\Payments\Exceptions\PaymentRefundException;
use Illuminate\Http\Request;

/**
 * SSLCommerz — hosted checkout (gwprocess v4) + server-side validation.
 * Docs: https://developer.sslcommerz.com/doc/v4/
 */
class SslCommerzDriver extends AbstractPaymentDriver
{
    public function key(): string
    {
        return 'sslcommerz';
    }

    public function initiate(PaymentIntent $intent): PaymentSession
    {
        $this->requireConfigured(['store_id', 'store_password']);

        $response = $this->send(fn () => $this->http()->asForm()->post('/gwprocess/v4/api.php', [
            'store_id' => $this->config['store_id'],
            'store_passwd' => $this->config['store_password'],
            'total_amount' => $intent->gatewayAmount(),
            'currency' => $intent->currency,
            'tran_id' => $intent->transactionId,
            'success_url' => $this->config['success_url'] ?? $this->callbackUrl(),
            'fail_url' => $this->config['fail_url'] ?? $this->callbackUrl(),
            'cancel_url' => $this->config['cancel_url'] ?? $this->callbackUrl(),
            'cus_name' => $intent->customerName ?? 'Customer',
            'cus_phone' => $intent->customerPhone ?? '01700000000',
            'cus_email' => $intent->customerEmail ?? 'customer@example.com',
            'cus_add1' => 'Bangladesh',
            'cus_city' => 'Dhaka',
            'cus_country' => 'Bangladesh',
            'shipping_method' => 'NO',
            'product_name' => $intent->description,
            'product_category' => 'education',
            'product_profile' => 'non-physical-goods',
        ]));

        $data = $this->json($response);

        if (($data['status'] ?? null) !== 'SUCCESS' || empty($data['GatewayPageURL'])) {
            throw new PaymentInitializationException(
                'SSLCommerz initiation failed: '.($data['failedreason'] ?? $response->status())
            );
        }

        return new PaymentSession(
            redirectUrl: $data['GatewayPageURL'],
            gatewayPaymentId: $data['sessionkey'] ?? null,
            instructions: ['sessionkey' => $data['sessionkey'] ?? null],
            raw: $data,
        );
    }

    public function verify(string $gatewayPaymentId, array $payload = []): PaymentVerification
    {
        $this->requireConfigured(['store_id', 'store_password']);

        $valId = $payload['val_id'] ?? $gatewayPaymentId;

        $response = $this->send(fn () => $this->http()->get('/validator/api/validationserverAPI.php', [
            'val_id' => $valId,
            'store_id' => $this->config['store_id'],
            'store_passwd' => $this->config['store_password'],
            'v' => 1,
            'format' => 'json',
        ]));

        $data = $this->json($response);

        $status = strtoupper((string) ($data['status'] ?? ''));
        $paid = $status === 'VALID' || $status === 'VALIDATED';

        return $this->verification(
            paid: $paid,
            paymentId: $data['sessionkey'] ?? $gatewayPaymentId,
            txnId: $data['tran_id'] ?? null,
            amount: isset($data['amount']) ? $this->toPoisha($data['amount']) : null,
            currency: $data['currency'] ?? null,
            reason: $paid ? null : ($data['status'] ?? 'unverified'),
            raw: $data,
        );
    }

    public function status(string $gatewayPaymentId): PaymentVerification
    {
        return $this->verify($gatewayPaymentId);
    }

    public function refund(PaymentTransaction $transaction, int $amountPoisha, string $reason): RefundResult
    {
        $this->requireConfigured(['store_id', 'store_password']);

        $valId = $transaction->gateway_payment_id;
        abort_unless($valId, 422, 'Transaction has no SSLCommerz val_id.');

        $response = $this->send(fn () => $this->http()->asForm()->post('/validator/api/merchantrefundvalidationAPI.php', [
            'val_id' => $valId,
            'store_id' => $this->config['store_id'],
            'store_passwd' => $this->config['store_password'],
            'refund_amount' => $this->toDecimal($amountPoisha),
            'refund_remarks' => $reason,
            'bank_name' => 'N/A',
        ]));

        $data = $this->json($response);
        $ok = ($data['status'] ?? '') === 'SUCCESS';

        if (! $ok) {
            throw new PaymentRefundException('SSLCommerz refund failed: '.($data['failedreason'] ?? 'unknown'));
        }

        return new RefundResult(true, $data['refund_ref_id'] ?? null, raw: $data);
    }

    public function cancel(PaymentTransaction $transaction): PaymentVerification
    {
        // SSLCommerz sessions expire on their own; there is no remote cancel.
        return $this->verification(false, $transaction->gateway_payment_id, reason: 'cancelled_locally');
    }

    public function handleCallback(Request $request): PaymentVerification
    {
        $valId = $request->input('val_id');
        if (! $valId) {
            throw new InvalidPaymentCallbackException('Missing val_id.');
        }

        // Never trust callback params — always re-validate server-side.
        return $this->verify($valId, $request->all());
    }

    /** Exposed for tests: signature validation is delegated to the validator API. */
    public function validateCallbackSignature(Request $request): bool
    {
        return (bool) $request->input('val_id');
    }
}
