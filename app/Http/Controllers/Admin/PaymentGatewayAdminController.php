<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentGateway;
use App\Models\PaymentTransaction;
use App\Services\Payments\PaymentFactory;
use App\Services\Payments\PaymentManager;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin: payment gateway registry — enable/disable drivers, see which are
 * configured, and browse gateway transactions.
 */
class PaymentGatewayAdminController extends Controller
{
    public function __construct(private PaymentManager $payments) {}

    public function index(): View
    {
        $rows = collect(PaymentFactory::available())->map(function (string $key) {
            $row = PaymentGateway::where('key', $key)->first();
            $cfg = (array) config("payment.gateways.{$key}", []);

            return [
                'key' => $key,
                'label' => $cfg['label'] ?? $key,
                'mode' => $cfg['mode'] ?? 'sandbox',
                'configured' => PaymentFactory::isConfigured($key),
                'active' => (bool) ($row?->is_active),
                'row' => $row,
            ];
        });

        $transactions = PaymentTransaction::with(['payable', 'payment'])
            ->when(request('gateway'), fn ($q, $g) => $q->where('gateway', $g))
            ->when(request('status'), fn ($q, $s) => $q->where('status', $s))
            ->latest()->paginate(20)->withQueryString();

        // Reconciliation: paid gateway transactions must all be settled
        // into receipts (payment_id set by InvoiceSettlementService).
        $paidTxns = PaymentTransaction::where('status', 'paid');
        $recon = [
            'paid_count' => (clone $paidTxns)->count(),
            'paid_poisha' => (int) (clone $paidTxns)->sum('amount_poisha'),
            'unsettled' => (clone $paidTxns)->whereNull('payment_id')->limit(20)->get(),
            'failed_7d' => PaymentTransaction::where('status', 'failed')->where('updated_at', '>=', now()->subDays(7))->count(),
            'pending' => PaymentTransaction::whereIn('status', ['initiated', 'pending'])->count(),
        ];

        return view('admin.payments.gateways', [
            'gateways' => $rows,
            'transactions' => $transactions,
            'recon' => $recon,
            'callbacks' => \App\Models\PaymentCallback::with('transaction:id,gateway,status')
                ->latest('received_at')->limit(20)->get(),
            'enabled' => PaymentFactory::enabledKeys(),
        ]);
    }

    public function toggle(Request $request, string $gateway): RedirectResponse
    {
        abort_unless(in_array($gateway, PaymentFactory::available(), true), 404);

        $row = PaymentGateway::firstOrCreate(
            ['key' => $gateway],
            ['is_active' => false]
        );
        $row->update(['is_active' => ! $row->is_active]);

        Audit::record('payment_gateway.toggled', $row, ['is_active' => ! $row->is_active], ['is_active' => $row->is_active], null);

        return back()->with('status', __('portal.payments.gateway_updated'));
    }

    public function verify(string $transaction): RedirectResponse
    {
        $txn = PaymentTransaction::findOrFail($transaction);

        try {
            $this->payments->verify($txn);
        } catch (\Throwable $e) {
            return back()->with('error', __('portal.payments.verify_failed'));
        }

        return back()->with('status', __('portal.payments.verify_done'));
    }

    public function cancel(string $transaction): RedirectResponse
    {
        $txn = PaymentTransaction::findOrFail($transaction);
        $this->payments->cancel($txn);

        return back()->with('status', __('portal.payments.cancelled'));
    }

    public function refund(Request $request, string $transaction): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $txn = PaymentTransaction::findOrFail($transaction);
        $amountPoisha = \App\Support\Money::toPoisha($data['amount']);

        try {
            $this->payments->refund($txn, $amountPoisha, $data['reason'] ?? 'Admin refund', $request->user()->id);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', __('portal.payments.refund_done'));
    }
}
