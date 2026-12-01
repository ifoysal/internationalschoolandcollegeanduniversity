<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campus;
use App\Models\Employee;
use App\Models\EmployeeSalaryAssignment;
use App\Models\PayrollItem;
use App\Models\PayrollPeriod;
use App\Models\PayrollRun;
use App\Models\PaymentMethod;
use App\Models\SalaryPayment;
use App\Services\CampusScopeService;
use App\Services\JournalService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PayrollController extends Controller
{
    public function __construct(
        private CampusScopeService $scope,
        private JournalService $journal,
    ) {}

    public function index(): View
    {
        $user = request()->user();
        $campusIds = $this->scopedCampusIds($user);

        $periods = PayrollPeriod::where('institution_id', $user->institution_id)
            ->with(['runs' => fn ($q) => $q->whereIn('campus_id', $campusIds)->with('campus:id,name_en')])
            ->orderByDesc('starts_on')->get();

        return view('admin.payroll.index', [
            'periods' => $periods,
            'campuses' => Campus::whereIn('id', $campusIds)->orderBy('code')->get(['id', 'code', 'name_en']),
        ]);
    }

    public function storePeriod(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:40'],
            'kind' => ['required', Rule::in(['monthly', 'weekly', 'daily'])],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
        ]);

        $period = PayrollPeriod::create($data + ['institution_id' => $request->user()->institution_id]);
        Audit::record('payroll_period.create', $period, null, $period->only(['name', 'starts_on', 'ends_on']), null);

        return redirect()->route('admin.payroll.index')->with('status', 'Payroll period created.');
    }

    public function generate(Request $request, PayrollPeriod $payrollPeriod): RedirectResponse
    {
        abort_unless($payrollPeriod->institution_id === $request->user()->institution_id, 403);
        $data = $request->validate(['campus_id' => ['required', 'string']]);
        $this->assertCampusAllowed($data['campus_id']);

        $run = PayrollRun::firstOrCreate(
            ['period_id' => $payrollPeriod->id, 'campus_id' => $data['campus_id']],
            ['status' => 'draft']
        );
        abort_if($run->status !== 'draft', 422, 'Run already exists and is not a draft.');

        $this->calculate($run, $payrollPeriod);

        return redirect()->route('admin.payroll.show', $run)->with('status', 'Payroll calculated.');
    }

    public function recalculate(PayrollRun $payrollRun): RedirectResponse
    {
        $this->assertRunAccess($payrollRun);
        abort_unless($payrollRun->status === 'draft', 422, 'Only draft runs can be recalculated.');

        $this->calculate($payrollRun, $payrollRun->period);

        return redirect()->route('admin.payroll.show', $payrollRun)->with('status', 'Payroll recalculated.');
    }

    public function approve(PayrollRun $payrollRun): RedirectResponse
    {
        $this->assertRunAccess($payrollRun);
        abort_unless($payrollRun->status === 'draft', 422);
        abort_if($payrollRun->items()->where('status', '!=', 'calculated')->exists() === false && $payrollRun->items()->count() === 0, 422, 'No payroll items.');

        DB::transaction(function () use ($payrollRun) {
            $payrollRun->items()->where('status', 'calculated')->update(['status' => 'approved']);
            $payrollRun->update([
                'status' => 'approved',
                'approved_by' => request()->user()->id,
                'approved_at' => now(),
            ]);
        });

        Audit::record('payroll_run.approve', $payrollRun, ['status' => 'draft'], ['status' => 'approved'], $payrollRun->campus_id);

        return redirect()->route('admin.payroll.show', $payrollRun)->with('status', 'Payroll run approved.');
    }

    public function pay(Request $request, PayrollRun $payrollRun): RedirectResponse
    {
        $this->assertRunAccess($payrollRun);
        abort_unless($payrollRun->status === 'approved', 422, 'Run must be approved before payment.');

        $data = $request->validate([
            'method_id' => ['required', 'string', 'exists:payment_methods,id'],
            'paid_on' => ['required', 'date'],
            'reference' => ['nullable', 'string', 'max:80'],
        ]);

        $method = PaymentMethod::findOrFail($data['method_id']);
        $user = $request->user();

        DB::transaction(function () use ($payrollRun, $method, $data, $user) {
            $totalNet = 0;
            foreach ($payrollRun->items()->where('status', 'approved')->with('employee')->get() as $item) {
                SalaryPayment::create([
                    'payroll_item_id' => $item->id,
                    'method_id' => $method->id,
                    'paid_on' => $data['paid_on'],
                    'reference' => $data['reference'] ?? null,
                ]);
                $item->update(['status' => 'paid']);
                $totalNet += (int) $item->net_poisha;
            }

            // Post salary expense journal: Dr 5000 Salaries / Cr cash-or-bank.
            $salaries = $this->journal->accountByCode($user->institution_id, '5000');
            $creditCode = $method->key === 'cash' ? '1000' : '1100';
            $cash = $this->journal->accountByCode($user->institution_id, $creditCode);

            $entry = $this->journal->post([
                ['account_id' => $salaries->id, 'debit_poisha' => $totalNet, 'campus_id' => $payrollRun->campus_id, 'memo' => 'Payroll '.$payrollRun->period->name],
                ['account_id' => $cash->id, 'credit_poisha' => $totalNet, 'campus_id' => $payrollRun->campus_id, 'memo' => 'Salary disbursement'],
            ], [
                'institution_id' => $user->institution_id,
                'source_type' => 'payroll_run',
                'source_id' => $payrollRun->id,
                'memo' => 'Payroll '.$payrollRun->period->name.' ('.$payrollRun->campus->name_en.')',
                'posted_by' => $user->id,
            ]);

            SalaryPayment::whereIn('payroll_item_id', $payrollRun->items()->pluck('id'))
                ->update(['journal_entry_id' => $entry->id]);

            $payrollRun->update(['status' => 'paid']);
        });

        Audit::record('payroll_run.pay', $payrollRun, ['status' => 'approved'], ['status' => 'paid'], $payrollRun->campus_id);

        return redirect()->route('admin.payroll.show', $payrollRun)->with('status', 'Payroll paid and journal posted.');
    }

    public function show(PayrollRun $payrollRun): View
    {
        $this->assertRunAccess($payrollRun);
        $payrollRun->load(['period', 'campus', 'items.employee.user.profile', 'items.components.component']);

        return view('admin.payroll.show', [
            'run' => $payrollRun,
            'methods' => PaymentMethod::where('is_active', true)->orderBy('key')->get(['id', 'key', 'name_en']),
        ]);
    }

    /**
     * Build payroll items for every active employee in the run's campus who
     * has a salary assignment effective during the period.
     */
    private function calculate(PayrollRun $run, PayrollPeriod $period): void
    {
        DB::transaction(function () use ($run, $period) {
            $run->items()->delete();

            $assignments = EmployeeSalaryAssignment::with(['employee', 'structure.components'])
                ->whereHas('employee', fn ($q) => $q->where('campus_id', $run->campus_id)->where('status', 'active'))
                ->where('effective_from', '<=', $period->ends_on)
                ->where(fn ($q) => $q->whereNull('effective_to')->orWhere('effective_to', '>=', $period->starts_on))
                ->get();

            foreach ($assignments as $assignment) {
                $basic = (int) $assignment->base_poisha;
                $gross = $basic;
                $deduction = 0;
                $components = [];

                foreach ($assignment->structure?->components ?? [] as $component) {
                    $amount = $component->calc_method === 'percent_of_basic'
                        ? (int) round($basic * ((int) $component->percent_bp) / 10000)
                        : (int) ($component->amount_poisha ?? 0);

                    if ($amount <= 0) {
                        continue;
                    }
                    $components[] = [$component, $amount];
                    if ($component->type === 'earning') {
                        $gross += $amount;
                    } else {
                        $deduction += $amount;
                    }
                }

                $item = PayrollItem::create([
                    'run_id' => $run->id,
                    'employee_id' => $assignment->employee_id,
                    'gross_poisha' => $gross,
                    'deduction_poisha' => $deduction,
                    'net_poisha' => max(0, $gross - $deduction),
                    'status' => 'calculated',
                ]);

                foreach ($components as [$component, $amount]) {
                    $item->components()->create([
                        'component_id' => $component->id,
                        'component_type' => $component->type,
                        'amount_poisha' => $amount,
                    ]);
                }
            }
        });
    }

    private function assertRunAccess(PayrollRun $run): void
    {
        $user = request()->user();
        abort_unless($run->period?->institution_id === $user->institution_id, 403);
        $this->assertCampusAllowed($run->campus_id);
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
