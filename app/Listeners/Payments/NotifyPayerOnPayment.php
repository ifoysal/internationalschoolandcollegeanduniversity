<?php

namespace App\Listeners\Payments;

use App\Events\Payments\PaymentSucceeded;
use App\Services\Sms\DTO\SmsMessage;
use App\Services\Sms\SmsService;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Sends the payer an SMS receipt confirmation when the transaction
 * metadata carries a customer phone. Runs after settlement; failures
 * are logged, never break the payment flow.
 */
class NotifyPayerOnPayment
{
    public function __construct(private SmsService $sms) {}

    public function handle(PaymentSucceeded $event): void
    {
        $txn = $event->transaction;
        $phone = $txn->metadata['customer_phone'] ?? null;

        if (! $phone || ! config('sms.enabled', true)) {
            return;
        }

        try {
            $this->sms->queue(
                new SmsMessage(
                    to: $phone,
                    body: 'Payment received: BDT '.number_format($txn->amount_poisha / 100, 2)
                        .' via '.$txn->gateway.'. Ref: '.substr($txn->id, -8).'. Thank you.',
                    reference: $txn->id,
                ),
                $txn->institution_id,
                null,
                'transactional',
            );
        } catch (Throwable $e) {
            Log::channel('sms')->warning('payer notification failed', [
                'transaction' => $txn->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
