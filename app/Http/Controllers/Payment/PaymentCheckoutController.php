<?php

namespace App\Http\Controllers\Payment;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Services\Payments\Exceptions\PaymentException;
use App\Services\Payments\PaymentFactory;
use App\Services\Payments\PaymentManager;
use App\Services\SelfServiceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Browser checkout flow: pick a gateway → initiate → redirect to the
 * hosted payment page. Complements the JSON API for self-service users.
 */
class PaymentCheckoutController extends Controller
{
    public function __construct(
        private PaymentManager $payments,
        private SelfServiceService $selfService,
    ) {}

    public function show(Request $request, Invoice $invoice): View
    {
        $this->authorizeInvoice($request, $invoice);

        return view('payment.checkout', [
            'invoice' => $invoice,
            'gateways' => collect(PaymentFactory::enabledKeys())
                ->map(fn ($key) => ['key' => $key, 'label' => PaymentFactory::make($key)->label()])
                ->values(),
        ]);
    }

    public function store(Request $request, Invoice $invoice): RedirectResponse
    {
        $this->authorizeInvoice($request, $invoice);

        $data = $request->validate([
            'gateway' => ['required', 'string', 'in:'.implode(',', PaymentFactory::available())],
        ]);

        $user = $request->user();

        try {
            $transaction = $this->payments->initiate(
                gateway: $data['gateway'],
                amountPoisha: (int) $invoice->balance_poisha,
                institutionId: $invoice->institution_id,
                payable: $invoice,
                campusId: $invoice->campus_id,
                meta: [
                    'description' => 'Invoice '.$invoice->invoice_no,
                    'customer_name' => $user->profile?->full_name_en ?? $user->email,
                    'customer_phone' => $user->phone,
                    'customer_email' => $user->email,
                ],
            );
        } catch (PaymentException $e) {
            return back()->with('error', $e->getMessage());
        }

        $redirect = $transaction->payload['redirect_url'] ?? null;
        if (! $redirect) {
            return redirect()->route('payments.result', $transaction->id);
        }

        return redirect()->away($redirect);
    }

    private function authorizeInvoice(Request $request, Invoice $invoice): void
    {
        $user = $request->user();
        // Student themselves, a verified guardian of the student, or staff
        // with payments.manage may pay the invoice.
        $isOwner = $invoice->student?->user_id === $user->id;
        $isGuardian = in_array($invoice->student_id, $this->selfService->visibleStudentIds($user), true);
        abort_unless($isOwner || $isGuardian || $user->can('payments.manage'), 403);
        abort_unless($invoice->institution_id === $user->institution_id, 404);
        abort_unless(in_array($invoice->status, ['issued', 'partial']) && $invoice->balance_poisha > 0, 422, 'Invoice is not payable.');
    }
}
