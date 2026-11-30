<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campus;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\PaymentMethod;
use App\Services\CampusScopeService;
use App\Services\JournalService;
use App\Support\Audit;
use App\Support\Money;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PaymentController extends Controller
{
    /** payment method key → debit account code */
    private const METHOD_ACCOUNTS = [
        'cash' => '1000',
        'bank_transfer' => '1100',
        'cheque' => '1100',
        'card' => '1100',
        'bkash' => '1100',
        'nagad' => '1100',
        'rocket' => '1100',
    ];

    public function __construct(
        private CampusScopeService $scope,
        private JournalService $journal,
    ) {}

    public function index(): View
    {
        $campusIds = $this->scopedCampusIds(request()->user());

        $payments = Payment::whereIn('campus_id', $campusIds)
            ->with(['campus', 'method', 'allocations.invoice.student.profile'])
            ->when(request('status'), fn ($q, $v) => $q->where('status', $v))
            ->orderByDesc('received_at')->orderByDesc('created_at')
            ->paginate(25)->withQueryString();

        return view('admin.payments.index', [
            'payments' => $payments,
            'campuses' => $this->campusOptions($campusIds),
        ]);
    }

    public function create(): View
    {
        $campusIds = $this->scopedCampusIds(request()->user());

        return view('admin.payments.form', [
            'campuses' => $this->campusOptions($campusIds),
            'methods' => PaymentMethod::where('is_active', true)->orderBy('key')->get(['id', 'key', 'name_en']),
            'openInvoices' => Invoice::whereIn('campus_id', $campusIds)
                ->whereIn('status', ['issued', 'partial'])
                ->where('balance_poisha', '>', 0)
                ->with('student.profile')
                ->orderBy('issue_date')->limit(200)->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'campus_id' => ['required', 'string'],
            'method_id' => ['required', 'string', 'exists:payment_methods,id'],
            'payer_name' => ['nullable', 'string', 'max:160'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'received_at' => ['nullable', 'date'],
            'allocations' => ['nullable', 'array'],
            'allocations.*.invoice_id' => ['required', 'string'],
            'allocations.*.amount' => ['nullable', 'numeric', 'min:0'],
            'idempotency_key' => ['nullable', 'string', 'max:80'],
        ]);

        $this->assertCampusAllowed($data['campus_id']);
        $amountPoisha = Money::toPoisha($data['amount']);

        $method = PaymentMethod::findOrFail($data['method_id']);

        $payment = DB::transaction(function () use ($data, $amountPoisha, $method, $request) {
            $payment = Payment::create([
                'campus_id' => $data['campus_id'],
                'institution_id' => $request->user()->institution_id,
                'receipt_no' => $this->nextReceiptNo($request->user()->institution_id),
                'payer_name' => $data['payer_name'] ?? null,
                'method_id' => $method->id,
                'provider' => 'manual',
                'amount_poisha' => $amountPoisha,
                'status' => 'verified',
                'received_at' => $data['received_at'] ?? now(),
                'verified_by' => $request->user()->id,
                'idempotency_key' => $data['idempotency_key'] ?? null,
            ]);

            $allocations = $this->resolveAllocations($payment, $data['allocations'] ?? [], $amountPoisha);

            if (! Settings::bool('finance_allow_partial_payment', true, $request->user()->institution_id)) {
                foreach ($allocations as [$invoice, $allocAmount]) {
                    if ($allocAmount < (int) $invoice->balance_poisha) {
                        abort(422, 'Partial payments are disabled; each invoice must be settled in full.');
                    }
                }
            }

            $allocated = 0;

            foreach ($allocations as [$invoice, $allocAmount]) {
                PaymentAllocation::create([
                    'payment_id' => $payment->id,
                    'invoice_id' => $invoice->id,
                    'amount_poisha' => $allocAmount,
                ]);
                $this->applyToInvoice($invoice, $allocAmount);
                $allocated += $allocAmount;
            }

            // Unallocated remainder is held as a student-fee advance.
            $advance = $amountPoisha - $allocated;

            $this->postPaymentJournal($payment, $method, $allocated, $advance);

            return $payment;
        });

        Audit::record('payment.create', $payment, null, ['amount_poisha' => $amountPoisha, 'receipt_no' => $payment->receipt_no], $payment->campus_id);

        return redirect()->route('admin.payments.index')->with('status', 'Payment recorded: '.$payment->receipt_no);
    }

    /**
     * Resolve explicit allocations or auto-allocate FIFO across the campus's
     * oldest open invoices up to the payment amount.
     */
    private function resolveAllocations(Payment $payment, array $raw, int $amountPoisha): array
    {
        $out = [];

        if (! empty($raw)) {
            foreach ($raw as $row) {
                $invoiceId = $row['invoice_id'] ?? null;
                $amt = isset($row['amount']) && $row['amount'] !== '' && $row['amount'] !== null
                    ? Money::toPoisha($row['amount'])
                    : null;
                if (! $invoiceId) {
                    continue;
                }
                $invoice = Invoice::whereKey($invoiceId)->where('campus_id', $payment->campus_id)
                    ->whereIn('status', ['issued', 'partial'])->where('balance_poisha', '>', 0)->first();
                if (! $invoice) {
                    continue;
                }
                $alloc = min($amt ?? $invoice->balance_poisha, $invoice->balance_poisha);
                if ($alloc > 0) {
                    $out[] = [$invoice, $alloc];
                }
            }

            return $out;
        }

        // Auto-allocate oldest-first.
        $remaining = $amountPoisha;
        $invoices = Invoice::where('campus_id', $payment->campus_id)
            ->whereIn('status', ['issued', 'partial'])->where('balance_poisha', '>', 0)
            ->orderBy('issue_date')->orderBy('created_at')->get();

        foreach ($invoices as $invoice) {
            if ($remaining <= 0) {
                break;
            }
            $alloc = min($remaining, (int) $invoice->balance_poisha);
            $out[] = [$invoice, $alloc];
            $remaining -= $alloc;
        }

        return $out;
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
            ['account_id' => $debit->id, 'debit_poisha' => $payment->amount_poisha, 'campus_id' => $payment->campus_id, 'memo' => 'Receipt '.$payment->receipt_no],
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
            'memo' => 'Receipt '.$payment->receipt_no,
            'posted_by' => auth()->id(),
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

    private function assertCampusAllowed(string $campusId): void
    {
        $user = request()->user();
        abort_unless(
            $this->scope->canAccess($user, $campusId)
                && Campus::whereKey($campusId)->where('institution_id', $user->institution_id)->exists(),
            403
        );
    }

    private function scopedCampusIds($user)
    {
        return $this->scope->applyTo(Campus::query(), $user, $user->institution_id)->pluck('id');
    }

    private function campusOptions($campusIds)
    {
        return Campus::whereIn('id', $campusIds)->orderBy('code')->get(['id', 'code', 'name_en']);
    }
}
