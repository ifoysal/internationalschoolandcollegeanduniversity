<?php

namespace App\Http\Controllers\Payment;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Services\Payments\Exceptions\PaymentException;
use App\Services\Payments\PaymentFactory;
use App\Services\Payments\PaymentManager;
use App\Services\SelfServiceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * REST-style payment endpoints.
 * POST /payments/initiate  — start a gateway payment for an invoice
 * GET  /payments/status/{transaction} — poll transaction state
 * POST /payments/verify    — force server-to-server verification
 */
class PaymentApiController extends Controller
{
    public function __construct(
        private PaymentManager $payments,
        private SelfServiceService $selfService,
    ) {}

    public function gateways(Request $request): JsonResponse
    {
        return response()->json([
            'data' => collect(PaymentFactory::enabledKeys())
                ->map(fn ($key) => ['key' => $key, 'label' => PaymentFactory::make($key)->label()])
                ->values(),
        ]);
    }

    public function initiate(Request $request): JsonResponse
    {
        $data = $request->validate([
            'invoice_id' => ['required', 'string', 'exists:invoices,id'],
            'gateway' => ['required', 'string', 'in:'.implode(',', PaymentFactory::available())],
            'idempotency_key' => ['nullable', 'string', 'max:80'],
        ]);

        $user = $request->user();
        $invoice = Invoice::with('student')->findOrFail($data['invoice_id']);

        // Owner (student), verified guardian of the student, or staff
        // with payments.manage.
        abort_unless($this->canPayInvoice($user, $invoice), 403);
        abort_unless($invoice->institution_id === $user->institution_id, 404);
        abort_unless(in_array($invoice->status, ['issued', 'partial']) && $invoice->balance_poisha > 0, 422, 'Invoice is not payable.');

        try {
            $transaction = $this->payments->initiate(
                gateway: $data['gateway'],
                amountPoisha: (int) $invoice->balance_poisha,
                institutionId: $invoice->institution_id,
                payable: $invoice,
                campusId: $invoice->campus_id,
                idempotencyKey: $data['idempotency_key'] ?? null,
                meta: [
                    'description' => 'Invoice '.$invoice->invoice_no,
                    'customer_name' => $user->profile?->full_name_en ?? $user->email,
                    'customer_phone' => $user->profile?->phone ?? null,
                    'customer_email' => $user->email,
                ],
            );
        } catch (PaymentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'data' => [
                'transaction_id' => $transaction->id,
                'status' => $transaction->status,
                'redirect_url' => $transaction->payload['redirect_url'] ?? null,
            ],
        ], 201);
    }

    public function status(Request $request, string $transaction): JsonResponse
    {
        $txn = $this->payments->find($transaction);
        abort_unless($txn, 404);
        $this->authorizeTransaction($request, $txn);

        return response()->json([
            'data' => [
                'id' => $txn->id,
                'gateway' => $txn->gateway,
                'status' => $txn->status,
                'amount_poisha' => $txn->amount_poisha,
                'paid_at' => $txn->paid_at,
            ],
        ]);
    }

    public function verify(Request $request): JsonResponse
    {
        $data = $request->validate(['transaction_id' => ['required', 'string']]);
        $txn = $this->payments->find($data['transaction_id']);
        abort_unless($txn, 404);
        $this->authorizeTransaction($request, $txn);

        try {
            $txn = $this->payments->verify($txn);
        } catch (\Throwable $e) {
            return response()->json(['message' => 'Verification failed.'], 502);
        }

        return response()->json(['data' => ['id' => $txn->id, 'status' => $txn->status]]);
    }

    private function authorizeTransaction(Request $request, $txn): void
    {
        $user = $request->user();
        $isOwner = $txn->payable instanceof Invoice && $this->canPayInvoice($user, $txn->payable);
        abort_unless($isOwner || $user->can('payments.manage'), 403);
        abort_unless($txn->institution_id === $user->institution_id, 404);
    }

    private function canPayInvoice($user, Invoice $invoice): bool
    {
        if ($invoice->student?->user_id === $user->id) {
            return true;
        }

        return in_array($invoice->student_id, $this->selfService->visibleStudentIds($user), true);
    }
}
