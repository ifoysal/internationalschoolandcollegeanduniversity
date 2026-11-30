<?php

namespace App\Listeners\Payments;

use App\Events\Payments\RefundCompleted;
use App\Models\Refund;
use App\Services\JournalService;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * When a gateway refund succeeds, mirror the manual refund workflow:
 * create a processed refunds row, post the journal reversal
 * (Dr AR / Cr settlement account) and mark the receipt reversed when
 * fully refunded. Idempotent via the refunds table check.
 */
class RecordGatewayRefund
{
    private const METHOD_ACCOUNTS = [
        'cash' => '1000',
        'bank_transfer' => '1100',
        'cheque' => '1100',
        'card' => '1100',
        'bkash' => '1100',
        'nagad' => '1100',
        'rocket' => '1100',
    ];

    public function __construct(private JournalService $journal) {}

    public function handle(RefundCompleted $event): void
    {
        $txn = $event->transaction;
        $payment = $txn->payment;

        if (! $payment) {
            return; // transaction was never settled into a receipt
        }

        try {
            DB::transaction(function () use ($txn, $payment, $event) {
                $exists = Refund::where('payment_id', $payment->id)
                    ->where('reason', 'like', '%gateway:'.$txn->id.'%')
                    ->exists();
                if ($exists) {
                    return;
                }

                $refund = Refund::create([
                    'payment_id' => $payment->id,
                    'amount_poisha' => $event->amountPoisha,
                    'reason' => 'Gateway refund via '.$txn->gateway.' (gateway:'.$txn->id.')',
                    'status' => 'processed',
                ]);

                $institutionId = $payment->institution_id;
                $ar = $this->journal->accountByCode($institutionId, '1200');
                $methodKey = $payment->method?->key ?? 'card';
                $creditCode = self::METHOD_ACCOUNTS[$methodKey] ?? '1100';
                $settlement = $this->journal->accountByCode($institutionId, $creditCode);

                $this->journal->post([
                    ['account_id' => $ar->id, 'debit_poisha' => $event->amountPoisha, 'campus_id' => $payment->campus_id, 'memo' => 'Gateway refund '.$payment->receipt_no],
                    ['account_id' => $settlement->id, 'credit_poisha' => $event->amountPoisha, 'campus_id' => $payment->campus_id, 'memo' => 'Gateway refund payout '.$payment->receipt_no],
                ], [
                    'institution_id' => $institutionId,
                    'source_type' => 'refund',
                    'source_id' => $refund->id,
                    'memo' => 'Gateway refund against '.$payment->receipt_no,
                    'posted_by' => null,
                ]);

                $remaining = (int) $payment->amount_poisha - Refund::where('payment_id', $payment->id)
                    ->whereIn('status', ['approved', 'processed'])->sum('amount_poisha');
                if ($remaining <= 0) {
                    $payment->update(['status' => 'reversed']);
                }

                Audit::record('refund.gateway_processed', $refund, null, [
                    'amount_poisha' => $event->amountPoisha,
                    'gateway' => $txn->gateway,
                    'receipt_no' => $payment->receipt_no,
                ], $payment->campus_id);
            });
        } catch (Throwable $e) {
            Log::channel('payment')->error('gateway refund recording failed', [
                'transaction' => $txn->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
