<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campus;
use App\Models\Payment;
use App\Models\Refund;
use App\Services\CampusScopeService;
use App\Services\JournalService;
use App\Support\Audit;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RefundController extends Controller
{
    public function __construct(
        private CampusScopeService $scope,
        private JournalService $journal,
    ) {}

    public function index(): View
    {
        $campusIds = $this->scopedCampusIds(request()->user());

        return view('admin.refunds.index', [
            'refunds' => Refund::whereHas('payment', fn ($q) => $q->whereIn('campus_id', $campusIds))
                ->with(['payment.method', 'payment.campus:id,name_en', 'requester:id,name_en', 'approver:id,name_en'])
                ->when(request('status'), fn ($q, $v) => $q->where('status', $v))
                ->latest()->paginate(25)->withQueryString(),
            'payments' => Payment::whereIn('campus_id', $campusIds)
                ->where('status', 'verified')
                ->with('campus:id,name_en', 'method:id,name_en')
                ->orderByDesc('received_at')->limit(200)->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'payment_id' => ['required', 'string'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $payment = Payment::findOrFail($data['payment_id']);
        $this->assertCampusAllowed($payment->campus_id);
        abort_unless($payment->status === 'verified', 422, 'Only verified payments can be refunded.');

        $amountPoisha = Money::toPoisha($data['amount']);
        abort_if($amountPoisha > (int) $payment->amount_poisha, 422, 'Refund exceeds payment amount.');

        $alreadyRefunded = Refund::where('payment_id', $payment->id)
            ->whereIn('status', ['approved', 'processed'])->sum('amount_poisha');
        abort_if($alreadyRefunded + $amountPoisha > (int) $payment->amount_poisha, 422, 'Total refunds exceed payment.');

        $refund = Refund::create([
            'payment_id' => $payment->id,
            'amount_poisha' => $amountPoisha,
            'reason' => $data['reason'] ?? null,
            'requested_by' => $request->user()->id,
            'status' => 'requested',
        ]);

        Audit::record('refund.request', $refund, null, ['amount_poisha' => $amountPoisha], $payment->campus_id);

        return redirect()->route('admin.refunds.index')->with('status', 'Refund requested.');
    }

    public function decide(Request $request, Refund $refund): RedirectResponse
    {
        $this->assertCampusAllowed($refund->payment->campus_id);
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'note' => ['nullable', 'string', 'max:500'],
        ]);
        abort_unless($refund->status === 'requested', 422, 'Refund already decided.');

        $refund->update([
            'status' => $data['decision'],
            'approved_by' => $data['decision'] === 'approved' ? $request->user()->id : null,
            'reason' => $refund->reason.(($data['note'] ?? null) ? ' | '.$data['note'] : ''),
        ]);

        Audit::record('refund.'.$data['decision'], $refund, ['status' => 'requested'], ['status' => $data['decision']], $refund->payment->campus_id);

        return redirect()->route('admin.refunds.index')->with('status', 'Refund '.$data['decision'].'.');
    }

    public function process(Refund $refund): RedirectResponse
    {
        $this->assertCampusAllowed($refund->payment->campus_id);
        abort_unless($refund->status === 'approved', 422, 'Refund must be approved first.');

        $user = request()->user();
        $payment = $refund->payment;
        $method = $payment->method;

        DB::transaction(function () use ($refund, $payment, $method, $user) {
            // Reverse the receipt: Dr AR(1200) / Cr cash-or-bank.
            $ar = $this->journal->accountByCode($user->institution_id, '1200');
            $creditCode = ($method?->key ?? 'cash') === 'cash' ? '1000' : '1100';
            $cash = $this->journal->accountByCode($user->institution_id, $creditCode);

            $this->journal->post([
                ['account_id' => $ar->id, 'debit_poisha' => (int) $refund->amount_poisha, 'campus_id' => $payment->campus_id, 'memo' => 'Refund '.$payment->receipt_no],
                ['account_id' => $cash->id, 'credit_poisha' => (int) $refund->amount_poisha, 'campus_id' => $payment->campus_id, 'memo' => 'Refund payout '.$payment->receipt_no],
            ], [
                'institution_id' => $user->institution_id,
                'source_type' => 'refund',
                'source_id' => $refund->id,
                'memo' => 'Refund against '.$payment->receipt_no,
                'posted_by' => $user->id,
            ]);

            $refund->update(['status' => 'processed']);

            // Fully refunded payments are marked reversed.
            $remaining = (int) $payment->amount_poisha - Refund::where('payment_id', $payment->id)
                ->whereIn('status', ['approved', 'processed'])->sum('amount_poisha');
            if ($remaining <= 0) {
                $payment->update(['status' => 'reversed']);
            }
        });

        Audit::record('refund.process', $refund, ['status' => 'approved'], ['status' => 'processed'], $payment->campus_id);

        return redirect()->route('admin.refunds.index')->with('status', 'Refund processed; journal posted.');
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
}
