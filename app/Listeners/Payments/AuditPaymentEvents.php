<?php

namespace App\Listeners\Payments;

use App\Events\Payments\PaymentCancelled;
use App\Events\Payments\PaymentFailed;
use App\Events\Payments\PaymentInitiated;
use App\Events\Payments\PaymentSucceeded;
use App\Events\Payments\RefundCompleted;
use App\Support\Audit;
use Illuminate\Support\Facades\Log;

/**
 * Writes audit_log + payment.log entries for every gateway lifecycle event.
 */
class AuditPaymentEvents
{
    public function handlePaymentInitiated(PaymentInitiated $event): void
    {
        $this->log('payment.initiated', $event->transaction, ['gateway' => $event->transaction->gateway]);
    }

    public function handlePaymentSucceeded(PaymentSucceeded $event): void
    {
        $this->log('payment.succeeded', $event->transaction, [
            'gateway' => $event->transaction->gateway,
            'gateway_txn_id' => $event->transaction->gateway_txn_id,
        ]);
    }

    public function handlePaymentFailed(PaymentFailed $event): void
    {
        $this->log('payment.failed', $event->transaction, [
            'gateway' => $event->transaction->gateway,
            'reason' => $event->reason,
        ]);
    }

    public function handlePaymentCancelled(PaymentCancelled $event): void
    {
        $this->log('payment.cancelled', $event->transaction, ['gateway' => $event->transaction->gateway]);
    }

    public function handleRefundCompleted(RefundCompleted $event): void
    {
        $this->log('payment.refund_completed', $event->transaction, [
            'amount_poisha' => $event->amountPoisha,
        ]);
    }

    private function log(string $action, $transaction, array $meta = []): void
    {
        Audit::record($action, $transaction, null, $meta + [
            'amount_poisha' => $transaction->amount_poisha,
            'gateway' => $transaction->gateway,
        ], $transaction->campus_id);

        Log::channel('payment')->info($action, [
            'transaction' => $transaction->id,
            'gateway' => $transaction->gateway,
            ...$meta,
        ]);
    }
}
