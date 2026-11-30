<?php

namespace App\Services\Payments;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\PaymentGateway;
use App\Models\PaymentMethod;
use App\Models\PaymentTransaction;
use App\Services\JournalService;
use App\Support\Audit;
use App\Support\Money;
use App\Support\Settings;
use Illuminate\Support\Facades\DB;

/**
 * Converts a paid PaymentTransaction into the institution's existing
 * finance records: payments row + invoice allocations + journal entry.
 * Mirrors Admin\PaymentController's recording logic so gateway receipts
 * are indistinguishable from manually recorded ones.
 */
class InvoiceSettlementService
{
    /** gateway key → payment_methods.key used for the receipt */
    private const METHOD_MAP = [
        'bkash' => 'bkash',
        'nagad' => 'nagad',
        'rocket' => 'rocket',
        'sslcommerz' => 'card',
        'aamarpay' => 'card',
        'zinipay' => 'card',
        'uddoktapay' => 'card',
    ];

    /** method key → debit account code (same map as PaymentController) */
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

    /** Settle a paid transaction against its payable invoice. Idempotent. */
    public function settle(PaymentTransaction $transaction): ?Payment
    {
        if ($transaction->payment_id) {
            return $transaction->payment; // already settled
        }

        $invoice = $transaction->payable;
        if (! $invoice instanceof Invoice) {
            return null;
        }

        return DB::transaction(function () use ($transaction, $invoice) {
            $transaction->refresh();
            if ($transaction->payment_id) {
                return $transaction->payment;
            }

            $methodKey = self::METHOD_MAP[$transaction->gateway] ?? 'card';
            $method = PaymentMethod::where('key', $methodKey)->where('is_active', true)->first()
                ?? PaymentMethod::where('key', 'cash')->firstOrFail();

            $amountPoisha = (int) $transaction->amount_poisha;
            $allocated = min($amountPoisha, max(0, (int) $invoice->balance_poisha));
            $advance = $amountPoisha - $allocated;

            $payment = Payment::create([
                'campus_id' => $invoice->campus_id,
                'institution_id' => $transaction->institution_id,
                'receipt_no' => $this->nextReceiptNo($transaction->institution_id),
                'payer_name' => $transaction->metadata['customer_name'] ?? null,
                'method_id' => $method->id,
                'gateway_id' => $transaction->payment_gateway_id,
                'provider' => $transaction->gateway,
                'provider_txn_id' => $transaction->gateway_txn_id ?? $transaction->gateway_payment_id,
                'idempotency_key' => 'gw-'.$transaction->id,
                'amount_poisha' => $amountPoisha,
                'status' => 'verified',
                'received_at' => $transaction->paid_at ?? now(),
                'verified_by' => null,
            ]);

            if ($allocated > 0) {
                PaymentAllocation::create([
                    'payment_id' => $payment->id,
                    'invoice_id' => $invoice->id,
                    'amount_poisha' => $allocated,
                ]);
                $this->applyToInvoice($invoice, $allocated);
            }

            $this->postPaymentJournal($payment, $method, $allocated, $advance);

            $transaction->update(['payment_id' => $payment->id]);

            Audit::record('payment.gateway_settled', $payment, null, [
                'amount_poisha' => $amountPoisha,
                'gateway' => $transaction->gateway,
                'transaction_id' => $transaction->id,
                'receipt_no' => $payment->receipt_no,
            ], $payment->campus_id);

            return $payment;
        });
    }

    private function applyToInvoice(Invoice $invoice, int $amountPoisha): void
    {
        $paid = (int) $invoice->paid_poisha + $amountPoisha;
        $balance = max(0, (int) $invoice->total_poisha - $paid);

        $invoice->update([
            'paid_poisha' => $paid,
            'balance_poisha' => $balance,
            'status' => $balance === 0 ? 'paid' : 'partial',
        ]);
    }

    private function postPaymentJournal(Payment $payment, PaymentMethod $method, int $allocatedPoisha, int $advancePoisha): void
    {
        $institutionId = $payment->institution_id;
        $debitCode = self::METHOD_ACCOUNTS[$method->key] ?? '1100';
        $debit = $this->journal->accountByCode($institutionId, $debitCode);
        $ar = $this->journal->accountByCode($institutionId, '1200');

        $lines = [
            ['account_id' => $debit->id, 'debit_poisha' => $payment->amount_poisha, 'campus_id' => $payment->campus_id, 'memo' => 'Gateway receipt '.$payment->receipt_no],
        ];
        if ($allocatedPoisha > 0) {
            $lines[] = ['account_id' => $ar->id, 'credit_poisha' => $allocatedPoisha, 'campus_id' => $payment->campus_id, 'memo' => 'Fee collection '.$payment->receipt_no];
        }
        if ($advancePoisha > 0) {
            $advances = $this->journal->accountByCode($institutionId, '2200');
            $lines[] = ['account_id' => $advances->id, 'credit_poisha' => $advancePoisha, 'campus_id' => $payment->campus_id, 'memo' => 'Fee advance '.$payment->receipt_no];
        }

        $this->journal->post($lines, [
            'institution_id' => $institutionId,
            'source_type' => 'payment',
            'source_id' => $payment->id,
            'memo' => 'Gateway receipt '.$payment->receipt_no,
            'posted_by' => null,
        ]);
    }

    private function nextReceiptNo(string $institutionId): string
    {
        $custom = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', Settings::string('finance_receipt_prefix', '', $institutionId)));
        $prefix = ($custom !== '' ? $custom : 'RCP').'-'.now()->format('Ym').'-';
        $last = Payment::where('institution_id', $institutionId)
            ->where('receipt_no', 'like', $prefix.'%')->orderByDesc('receipt_no')->lockForUpdate()->value('receipt_no');
        $seq = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }
}
