<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campus;
use App\Models\Invoice;
use App\Models\StudentEnrollment;
use App\Models\StudentFeeAssignment;
use App\Services\CampusScopeService;
use App\Services\JournalService;
use App\Support\Audit;
use App\Support\Money;
use App\Support\PdfFonts;
use App\Support\Settings;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function __construct(
        private CampusScopeService $scope,
        private JournalService $journal,
    ) {}

    public function index(): View
    {
        $campusIds = $this->scopedCampusIds(request()->user());

        $invoices = Invoice::whereIn('campus_id', $campusIds)
            ->with(['student.profile', 'campus', 'enrollment'])
            ->when(request('status'), fn ($q, $v) => $q->where('status', $v))
            ->when(request('student_id'), fn ($q, $v) => $q->where('student_id', $v))
            ->orderByDesc('issue_date')->orderByDesc('created_at')
            ->paginate(25)->withQueryString();

        return view('admin.invoices.index', [
            'invoices' => $invoices,
            'campuses' => $this->campusOptions($campusIds),
        ]);
    }

    public function create(): View
    {
        $campusIds = $this->scopedCampusIds(request()->user());

        return view('admin.invoices.form', [
            'enrollments' => StudentEnrollment::whereIn('campus_id', $campusIds)->where('status', 'active')
                ->with('student.profile', 'campus', 'feeAssignments.structure.items.feeType')
                ->orderByDesc('started_on')->limit(300)->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'enrollment_id' => ['required', 'string'],
            'fee_assignment_id' => ['required', 'string'],
            'due_date' => ['nullable', 'date'],
        ]);

        $enrollment = StudentEnrollment::with('student.profile', 'campus')->findOrFail($data['enrollment_id']);
        $assignment = StudentFeeAssignment::with('structure.items.feeType')
            ->where('enrollment_id', $enrollment->id)->findOrFail($data['fee_assignment_id']);

        $this->assertCampusAllowed($enrollment->campus_id);
        $structure = $assignment->structure;
        abort_unless($structure && $structure->items->isNotEmpty(), 422, 'Fee structure has no items.');

        $dueDays = Settings::int('finance_invoice_due_days', 0, $request->user()->institution_id);
        $dueDate = $data['due_date'] ?? ($dueDays > 0 ? now()->addDays($dueDays)->toDateString() : null);

        $invoice = DB::transaction(function () use ($enrollment, $structure, $dueDate, $request) {
            $invoice = Invoice::create([
                'institution_id' => $request->user()->institution_id,
                'campus_id' => $enrollment->campus_id,
                'invoice_no' => $this->nextInvoiceNo($request->user()->institution_id),
                'student_id' => $enrollment->student_id,
                'enrollment_id' => $enrollment->id,
                'billing_name_snapshot' => $enrollment->student?->profile?->name_en,
                'status' => 'draft',
                'due_date' => $dueDate,
                'total_poisha' => 0,
                'paid_poisha' => 0,
                'discount_poisha' => 0,
                'balance_poisha' => 0,
            ]);

            $total = 0;
            foreach ($structure->items as $item) {
                $lineTotal = $item->amount_poisha;
                $invoice->items()->create([
                    'fee_type_id' => $item->fee_type_id,
                    'description' => $item->feeType?->name_en ?? 'Fee',
                    'qty' => 1,
                    'unit_poisha' => $item->amount_poisha,
                    'discount_poisha' => 0,
                    'total_poisha' => $lineTotal,
                ]);
                $total += $lineTotal;
            }

            $invoice->update([
                'total_poisha' => $total,
                'balance_poisha' => $total,
            ]);

            return $invoice;
        });

        Audit::record('invoice.create', $invoice, null, ['total_poisha' => $invoice->total_poisha], $invoice->campus_id);

        return redirect()->route('admin.invoices.show', $invoice)->with('status', 'Invoice created (draft).');
    }

    public function show(Invoice $invoice): View
    {
        $this->assertCampusAllowed($invoice->campus_id);
        $invoice->load(['student.profile', 'campus', 'enrollment', 'items.feeType', 'allocations.payment.method']);

        return view('admin.invoices.show', [
            'invoice' => $invoice,
            'canManage' => request()->user()->hasPermission('invoices.manage'),
        ]);
    }

    public function pdf(Invoice $invoice)
    {
        $this->assertCampusAllowed($invoice->campus_id);
        $invoice->load(['student.profile', 'campus', 'enrollment.program', 'items.feeType', 'allocations.payment.method', 'institution']);

        PdfFonts::ensure();
        $pdf = Pdf::loadView('admin.invoices.pdf', [
            'invoice' => $invoice,
        ])->setPaper('a4');

        return $pdf->stream($invoice->invoice_no.'.pdf');
    }

    public function issue(Invoice $invoice): RedirectResponse
    {
        $this->assertCampusAllowed($invoice->campus_id);
        abort_unless($invoice->status === 'draft', 422, 'Only draft invoices can be issued.');

        $user = request()->user();
        $institutionId = $user->institution_id;

        DB::transaction(function () use ($invoice, $user, $institutionId) {
            $invoice->load('items');
            $ar = $this->journal->accountByCode($institutionId, '1200');
            $income = $this->journal->accountByCode($institutionId, '4000');

            $entry = $this->journal->post([
                ['account_id' => $ar->id, 'debit_poisha' => $invoice->total_poisha, 'campus_id' => $invoice->campus_id, 'memo' => 'Invoice '.$invoice->invoice_no],
                ['account_id' => $income->id, 'credit_poisha' => $invoice->total_poisha, 'campus_id' => $invoice->campus_id, 'memo' => 'Fee income '.$invoice->invoice_no],
            ], [
                'institution_id' => $institutionId,
                'source_type' => 'invoice',
                'source_id' => $invoice->id,
                'memo' => 'Invoice '.$invoice->invoice_no,
                'posted_by' => $user->id,
            ]);

            $invoice->update([
                'status' => 'issued',
                'issue_date' => now()->toDateString(),
                'journal_entry_id' => $entry->id,
            ]);
        });

        Audit::record('invoice.issue', $invoice, ['status' => 'draft'], ['status' => 'issued'], $invoice->campus_id);

        return redirect()->route('admin.invoices.show', $invoice)->with('status', 'Invoice issued.');
    }

    public function cancel(Invoice $invoice): RedirectResponse
    {
        $this->assertCampusAllowed($invoice->campus_id);
        abort_unless(in_array($invoice->status, ['draft', 'issued'], true), 422);
        abort_if($invoice->paid_poisha > 0, 422, 'Invoice has payments; reverse them first.');

        $invoice->update(['status' => 'cancelled']);

        Audit::record('invoice.cancel', $invoice, null, ['status' => 'cancelled'], $invoice->campus_id);

        return redirect()->route('admin.invoices.show', $invoice)->with('status', 'Invoice cancelled.');
    }

    public function lateFee(Request $request, Invoice $invoice): RedirectResponse
    {
        $this->assertCampusAllowed($invoice->campus_id);
        abort_unless(in_array($invoice->status, ['issued', 'partial'], true), 422, 'Invoice is not open.');
        $graceDays = Settings::int('finance_late_fee_grace_days', 0, $invoice->institution_id);
        abort_if($invoice->due_date === null || now()->lte($invoice->due_date->copy()->addDays($graceDays)), 422, 'Invoice is not overdue.');

        $data = $request->validate(['amount' => ['nullable', 'numeric', 'min:0.01']]);

        if (isset($data['amount'])) {
            $amountPoisha = Money::toPoisha($data['amount']);
        } else {
            $percent = Settings::int('finance_late_fee_percent', 0, $invoice->institution_id);
            abort_if($percent <= 0, 422, 'No late fee percentage configured in Settings.');
            $amountPoisha = (int) round(((int) $invoice->balance_poisha) * $percent / 100);
            abort_if($amountPoisha <= 0, 422, 'Calculated late fee is zero.');
        }

        DB::transaction(function () use ($invoice, $amountPoisha) {
            $invoice->items()->create([
                'fee_type_id' => null,
                'description' => 'Late fee — '.$invoice->invoice_no,
                'qty' => 1,
                'unit_poisha' => $amountPoisha,
                'discount_poisha' => 0,
                'total_poisha' => $amountPoisha,
            ]);
            $invoice->update([
                'total_poisha' => (int) $invoice->total_poisha + $amountPoisha,
                'balance_poisha' => (int) $invoice->balance_poisha + $amountPoisha,
            ]);
        });

        Audit::record('invoice.late_fee', $invoice, null, ['amount_poisha' => $amountPoisha], $invoice->campus_id);

        return redirect()->route('admin.invoices.show', $invoice)->with('status', 'Late fee added.');
    }

    private function nextInvoiceNo(string $institutionId): string
    {
        $base = strtoupper(preg_replace('/[^A-Za-z0-9-]/', '', Settings::string('finance_invoice_prefix', 'INV', $institutionId)));
        $prefix = ($base !== '' ? $base : 'INV').'-'.now()->format('Ym').'-';
        $last = Invoice::where('institution_id', $institutionId)
            ->where('invoice_no', 'like', $prefix.'%')->orderByDesc('invoice_no')->lockForUpdate()->value('invoice_no');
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
