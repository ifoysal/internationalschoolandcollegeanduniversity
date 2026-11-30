<?php

namespace App\Listeners\Payments;

use App\Events\Payments\PaymentSucceeded;
use App\Services\Payments\InvoiceSettlementService;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * When a gateway payment succeeds, settle it into the finance ledger
 * (payments + allocations + journal) if it was initiated against an invoice.
 */
class SettleInvoiceOnPayment
{
    public function __construct(private InvoiceSettlementService $settlement) {}

    public function handle(PaymentSucceeded $event): void
    {
        try {
            $this->settlement->settle($event->transaction);
        } catch (Throwable $e) {
            // Settlement failure must not break the callback; it is logged
            // for reconciliation and can be retried via verify().
            Log::channel('payment')->error('settlement failed', [
                'transaction' => $event->transaction->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
