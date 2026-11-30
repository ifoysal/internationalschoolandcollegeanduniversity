<?php

namespace App\Services\Payments;

use App\Events\Payments\PaymentCancelled;
use App\Events\Payments\PaymentFailed;
use App\Events\Payments\PaymentInitiated;
use App\Events\Payments\PaymentSucceeded;
use App\Events\Payments\RefundCompleted;
use App\Models\PaymentCallback;
use App\Models\PaymentTransaction;
use App\Services\Payments\Contracts\PaymentGateway;
use App\Services\Payments\DTO\PaymentIntent;
use App\Services\Payments\DTO\PaymentSession;
use App\Services\Payments\DTO\PaymentVerification;
use App\Services\Payments\DTO\RefundResult;
use App\Services\Payments\Enums\PaymentTransactionStatus;
use App\Services\Payments\Exceptions\InvalidPaymentCallbackException;
use App\Services\Payments\Exceptions\InvalidPaymentSignatureException;
use App\Services\Payments\Exceptions\PaymentException;
use App\Services\Payments\Exceptions\PaymentInitializationException;
use App\Services\Payments\Exceptions\PaymentRefundException;
use App\Support\Audit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Orchestrates the whole gateway lifecycle. Controllers and domain code
 * only talk to this service — never to drivers directly.
 */
class PaymentService
{

    /**
     * Initiate a payment: create the transaction row, call the driver,
     * persist the gateway session, dispatch PaymentInitiated.
     */
    public function initiate(
        string $gatewayKey,
        int $amountPoisha,
        string $institutionId,
        ?Model $payable = null,
        array $meta = [],
        ?string $idempotencyKey = null,
        ?string $campusId = null,
    ): PaymentTransaction {
        if (! config('payment.enabled', true)) {
            throw new PaymentInitializationException('Online payments are disabled.');
        }

        $driver = PaymentFactory::make($gatewayKey, $institutionId);
        $this->assertGatewayEnabled($gatewayKey, $institutionId);

        // One open transaction per payable — a second checkout while a
        // payment is still in flight would double-charge the payer.
        if ($payable !== null) {
            $open = PaymentTransaction::whereMorphedTo('payable', $payable)
                ->whereIn('status', [
                    PaymentTransactionStatus::Initiated->value,
                    PaymentTransactionStatus::Pending->value,
                ])
                ->where('expires_at', '>', now())
                ->exists();

            if ($open) {
                throw new PaymentInitializationException('A payment for this invoice is already in progress.');
            }
        }

        $transaction = PaymentTransaction::create([
            'institution_id' => $institutionId,
            'campus_id' => $campusId,
            'gateway' => $gatewayKey,
            'payment_gateway_id' => $this->gatewayRowId($gatewayKey, $institutionId),
            'payable_type' => $payable?->getMorphClass(),
            'payable_id' => $payable?->getKey(),
            'idempotency_key' => $idempotencyKey,
            'amount_poisha' => $amountPoisha,
            'currency' => $meta['currency'] ?? 'BDT',
            'status' => PaymentTransactionStatus::Initiated->value,
            'metadata' => $meta,
            'expires_at' => now()->addMinutes((int) config('payment.session_ttl_minutes', 30)),
        ]);

        $intent = new PaymentIntent(
            transactionId: $transaction->id,
            amountPoisha: $amountPoisha,
            currency: $transaction->currency,
            description: $meta['description'] ?? 'Payment '.$transaction->id,
            customerName: $meta['customer_name'] ?? null,
            customerPhone: $meta['customer_phone'] ?? null,
            customerEmail: $meta['customer_email'] ?? null,
            metadata: $meta,
        );

        try {
            /** @var PaymentSession $session */
            $session = $driver->initiate($intent);
        } catch (PaymentException $e) {
            $transaction->update(['status' => PaymentTransactionStatus::Failed->value]);
            PaymentFailed::dispatch($transaction->fresh(), $e->getMessage());
            throw $e;
        }

        $transaction->update([
            'gateway_payment_id' => $session->gatewayPaymentId,
            'payload' => [
                'redirect_url' => $session->redirectUrl,
                'instructions' => $session->instructions,
            ] + $session->raw,
            'status' => $session->redirectUrl ? PaymentTransactionStatus::Pending->value : PaymentTransactionStatus::Initiated->value,
        ]);

        PaymentInitiated::dispatch($transaction->fresh());

        return $transaction->fresh();
    }

    /**
     * Handle an inbound callback/webhook. Idempotent: the same gateway
     * event is processed once; replays return the existing outcome.
     */
    public function handleCallback(string $gatewayKey, Request $request): PaymentTransaction
    {
        // Resolve the institution first when possible so institution-scoped
        // credentials are used for verification.
        $institutionId = $this->resolveCallbackInstitution($gatewayKey, $request);
        $driver = PaymentFactory::make($gatewayKey, $institutionId);

        try {
            $verification = $driver->handleCallback($request);
        } catch (InvalidPaymentSignatureException|InvalidPaymentCallbackException $e) {
            $this->logCallback($gatewayKey, $request, false, null, $e->getMessage());
            throw $e;
        }

        return $this->applyVerification($gatewayKey, $request, $verification, $driver);
    }

    /** On-demand server-to-server verification (status check / reconcile). */
    public function verify(PaymentTransaction $transaction): PaymentTransaction
    {
        $driver = PaymentFactory::make($transaction->gateway, $transaction->institution_id);

        try {
            $verification = $driver->verify(
                (string) $transaction->gateway_payment_id,
                $transaction->payload ?? []
            );
        } catch (Throwable $e) {
            Log::channel('payment')->warning('verify failed', [
                'transaction' => $transaction->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }

        return $this->applyVerification($transaction->gateway, null, $verification, $driver, $transaction);
    }

    /** Refund a paid transaction through its driver. */
    public function refund(PaymentTransaction $transaction, int $amountPoisha, string $reason, ?string $userId = null): RefundResult
    {
        abort_unless($transaction->status === PaymentTransactionStatus::Paid->value, 422, 'Only paid transactions can be refunded.');
        abort_if($amountPoisha > (int) $transaction->amount_poisha, 422, 'Refund exceeds transaction amount.');

        $driver = PaymentFactory::make($transaction->gateway, $transaction->institution_id);

        try {
            $result = $driver->refund($transaction, $amountPoisha, $reason);
        } catch (PaymentRefundException $e) {
            Audit::record('payment.refund_failed', $transaction, null, ['amount_poisha' => $amountPoisha, 'error' => $e->getMessage()], $transaction->campus_id);
            throw $e;
        }

        if ($result->success) {
            $transaction->update(['status' => PaymentTransactionStatus::Refunded->value]);
            RefundCompleted::dispatch($transaction->fresh(), $amountPoisha);
            Audit::record('payment.refunded', $transaction, null, ['amount_poisha' => $amountPoisha, 'gateway_refund_id' => $result->gatewayRefundId], $transaction->campus_id);
        }

        return $result;
    }

    /** Cancel an unpaid transaction locally + remotely. */
    public function cancel(PaymentTransaction $transaction): PaymentTransaction
    {
        $current = PaymentTransactionStatus::fromModel($transaction);
        abort_unless($current->canTransitionTo(PaymentTransactionStatus::Cancelled), 422, 'Transaction cannot be cancelled.');

        try {
            PaymentFactory::make($transaction->gateway, $transaction->institution_id)->cancel($transaction);
        } catch (Throwable $e) {
            Log::channel('payment')->warning('remote cancel failed', ['transaction' => $transaction->id, 'error' => $e->getMessage()]);
        }

        $transaction->update(['status' => PaymentTransactionStatus::Cancelled->value]);
        PaymentCancelled::dispatch($transaction->fresh());

        return $transaction->fresh();
    }

    /** Expire stale initiated/pending transactions (run from scheduler). */
    public function expireStale(): int
    {
        $count = 0;
        PaymentTransaction::whereIn('status', [
            PaymentTransactionStatus::Initiated->value,
            PaymentTransactionStatus::Pending->value,
        ])->where('expires_at', '<', now())->chunkById(100, function ($rows) use (&$count) {
            foreach ($rows as $row) {
                $row->update(['status' => PaymentTransactionStatus::Expired->value]);
                $count++;
            }
        });

        return $count;
    }

    public function transaction(string $id): ?PaymentTransaction
    {
        return PaymentTransaction::with(['payable', 'payment'])->find($id);
    }

    // ------------------------------------------------------------------

    private function applyVerification(
        string $gatewayKey,
        ?Request $request,
        PaymentVerification $verification,
        PaymentGateway $driver,
        ?PaymentTransaction $known = null,
    ): PaymentTransaction {
        $transaction = $known ?? $this->resolveTransaction($gatewayKey, $verification, $request);

        if (! $transaction) {
            $this->logCallback($gatewayKey, $request, true, null, 'unknown_transaction');
            throw new InvalidPaymentCallbackException('Unknown payment transaction.');
        }

        // Idempotency: already-final states are returned untouched.
        if (in_array($transaction->status, [
            PaymentTransactionStatus::Paid->value,
            PaymentTransactionStatus::Refunded->value,
        ], true)) {
            return $transaction;
        }

        // Amount must match what we asked for.
        if ($verification->paid && $verification->amountPoisha !== null
            && $verification->amountPoisha !== (int) $transaction->amount_poisha) {
            $transaction->update(['status' => PaymentTransactionStatus::Failed->value]);
            PaymentFailed::dispatch($transaction->fresh(), 'amount_mismatch');
            throw new InvalidPaymentCallbackException('Callback amount does not match transaction.');
        }

        return DB::transaction(function () use ($transaction, $verification, $gatewayKey, $request) {
            $updates = [
                'gateway_txn_id' => $verification->gatewayTransactionId ?? $transaction->gateway_txn_id,
                'payload' => array_merge($transaction->payload ?? [], ['last_verification' => $verification->raw]),
            ];

            if ($verification->paid) {
                $updates['status'] = PaymentTransactionStatus::Paid->value;
                $updates['paid_at'] = now();
            } elseif ($verification->failureReason) {
                $updates['status'] = PaymentTransactionStatus::Failed->value;
            }

            $transaction->update($updates);

            if ($verification->paid) {
                PaymentSucceeded::dispatch($transaction->fresh());
            } elseif ($verification->failureReason) {
                PaymentFailed::dispatch($transaction->fresh(), $verification->failureReason);
            }

            if ($request) {
                $this->logCallback($gatewayKey, $request, true, $transaction->id);
            }

            return $transaction->fresh();
        });
    }

    private function resolveTransaction(string $gatewayKey, PaymentVerification $v, ?Request $request): ?PaymentTransaction
    {
        // Prefer our own transaction id carried through metadata/callback.
        $ownId = $request?->input('transaction_id')
            ?? $request?->input('tran_id')
            ?? data_get($v->raw, 'metadata.transaction_id')
            ?? data_get($v->raw, 'reference');

        if ($ownId && ($t = PaymentTransaction::find($ownId))) {
            return $t;
        }

        if ($v->gatewayPaymentId) {
            return PaymentTransaction::where('gateway', $gatewayKey)
                ->where('gateway_payment_id', $v->gatewayPaymentId)->first();
        }

        return null;
    }

    private function logCallback(string $gateway, ?Request $request, bool $signatureOk, ?string $transactionId, ?string $error = null): void
    {
        PaymentCallback::create([
            'payment_transaction_id' => $transactionId,
            'gateway' => $gateway,
            'event_id' => $request ? ($request->input('event_id') ?? $request->input('tran_id') ?? $request->input('invoice_number') ?? $request->input('paymentID')) : null,
            'signature_ok' => $signatureOk,
            'payload' => $request ? $this->maskPayload($request->all()) : null,
            'processed' => $error === null,
            'error' => $error ? \Illuminate\Support\Str::limit($error, 500) : null,
            'received_at' => now(),
        ]);
    }

    /** Strip secrets/PII-ish fields before persisting callback payloads. */
    private function maskPayload(array $payload): array
    {
        $masked = [];
        foreach ($payload as $key => $value) {
            $lower = strtolower((string) $key);
            if (preg_match('/secret|password|signature|token|key|card|cvv/i', $lower)) {
                $masked[$key] = '[redacted]';
            } elseif (is_scalar($value) || $value === null) {
                $masked[$key] = $value;
            } else {
                $masked[$key] = '[complex]';
            }
        }

        return $masked;
    }

    private function assertGatewayEnabled(string $gatewayKey, ?string $institutionId = null): void
    {
        // Institution-scoped row wins; fall back to the global row.
        $row = $this->gatewayRow($gatewayKey, $institutionId);
        if ($row && ! $row->is_active) {
            throw new PaymentInitializationException("Gateway '{$gatewayKey}' is disabled.");
        }
    }

    private function gatewayRowId(string $gatewayKey, ?string $institutionId = null): ?string
    {
        return $this->gatewayRow($gatewayKey, $institutionId)?->id;
    }

    private function gatewayRow(string $gatewayKey, ?string $institutionId = null): ?\App\Models\PaymentGateway
    {
        return \App\Models\PaymentGateway::query()
            ->where('key', $gatewayKey)
            ->where(fn ($q) => $q->where('institution_id', $institutionId)->when($institutionId === null, fn ($q2) => $q2->whereNull('institution_id')))
            ->first()
            ?? \App\Models\PaymentGateway::whereNull('institution_id')->where('key', $gatewayKey)->first();
    }

    /** Best-effort institution lookup from callback params before verification. */
    private function resolveCallbackInstitution(string $gatewayKey, Request $request): ?string
    {
        foreach (['paymentID', 'invoice_number', 'orderId', 'order_id', 'payment_id', 'sessionkey', 'val_id'] as $field) {
            $value = $request->input($field);
            if (! $value) {
                continue;
            }
            $txn = PaymentTransaction::where('gateway', $gatewayKey)
                ->where('gateway_payment_id', (string) $value)->first();
            // val_id/sessionkey aren't stored; also try our own transaction id.
            $txn ??= PaymentTransaction::find((string) $value);
            if ($txn) {
                return $txn->institution_id;
            }
        }

        return null;
    }
}
