<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campus;
use App\Models\ExportBatch;
use App\Models\ScheduledReport;
use App\Services\CampusScopeService;
use App\Support\Audit;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(private CampusScopeService $scope) {}

    /** Report catalog: key => [domain, title, description]. */
    private const REPORTS = [
        'academic.students-by-class' => ['Academic', 'Students by class', 'Active enrollments grouped by class and campus.'],
        'academic.attendance-summary' => ['Academic', 'Attendance summary', 'Student attendance counts by date and status.'],
        'finance.fee-collection' => ['Finance', 'Fee collection', 'Verified payments grouped by method and campus.'],
        'finance.invoice-aging' => ['Finance', 'Invoice aging', 'Invoice counts and balances by status.'],
        'finance.expense-summary' => ['Finance', 'Expense summary', 'Expenses grouped by category and status.'],
        'finance.gateway-reconciliation' => ['Finance', 'Gateway reconciliation', 'Gateway collections vs refunds and unsettled transactions.'],
        'hr.employee-directory' => ['HR', 'Employee directory', 'Employees with designation, department and campus.'],
        'hr.leave-summary' => ['HR', 'Leave summary', 'Leave applications grouped by type and status.'],
        'ops.library-circulation' => ['Operations', 'Library circulation', 'Book issues grouped by status.'],
        'ops.hostel-occupancy' => ['Operations', 'Hostel occupancy', 'Beds total vs occupied per hostel.'],
        'ops.transport-allocations' => ['Operations', 'Transport allocations', 'Student transport allocations by route and status.'],
    ];

    public function index(): View
    {
        $user = request()->user();

        return view('admin.reports.index', [
            'reports' => self::REPORTS,
            'schedules' => ScheduledReport::where('institution_id', $user->institution_id)
                ->with('creator:id,name_en')->latest()->get(),
            'reportKeys' => array_keys(self::REPORTS),
        ]);
    }

    public function show(Request $request, string $key): View
    {
        $report = $this->reportOrFail($key);
        $result = $this->run($key, $request);

        return view('admin.reports.show', [
            'key' => $key,
            'title' => $report[1],
            'columns' => $result['columns'],
            'rows' => $result['rows'],
            'filters' => $this->filters($request),
            'campuses' => $this->campusOptions($request->user()),
            'academicYears' => \App\Models\AcademicYear::where('institution_id', $request->user()->institution_id)->orderByDesc('starts_on')->get(['id', 'name']),
        ]);
    }

    public function export(Request $request, string $key): StreamedResponse
    {
        $this->reportOrFail($key);
        $user = $request->user();
        $result = $this->run($key, $request);
        $filters = $this->filters($request);

        ExportBatch::create([
            'institution_id' => $user->institution_id,
            'user_id' => $user->id,
            'report_key' => $key,
            'format' => 'csv',
            'params' => $filters,
            'row_count' => count($result['rows']),
            'status' => 'completed',
        ]);
        \App\Models\DataAccessLog::create([
            'user_id' => $user->id,
            'action' => 'export',
            'context' => ['report' => $key, 'rows' => count($result['rows'])],
            'ip' => $request->ip(),
        ]);
        Audit::record('report.export', null, null, ['report' => $key, 'rows' => count($result['rows'])], null);

        $filename = str_replace('.', '-', $key).'-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($result) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $result['columns']);
            foreach ($result['rows'] as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function storeSchedule(Request $request): \Illuminate\Http\RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'report_key' => ['required', Rule::in(array_keys(self::REPORTS))],
            'frequency' => ['required', Rule::in(['daily', 'weekly', 'monthly'])],
            'recipients' => ['nullable', 'string', 'max:500'],
        ]);

        $schedule = ScheduledReport::create([
            'institution_id' => $request->user()->institution_id,
            'name' => $data['name'],
            'report_key' => $data['report_key'],
            'frequency' => $data['frequency'],
            'params' => null,
            'recipients' => array_values(array_filter(array_map('trim', explode(',', $data['recipients'] ?? '')))),
            'is_active' => true,
            'next_run_at' => now()->add($data['frequency'] === 'daily' ? '1 day' : ($data['frequency'] === 'weekly' ? '1 week' : '1 month')),
            'created_by' => $request->user()->id,
        ]);

        Audit::record('report.schedule.create', $schedule, null, null, null);

        return redirect()->route('admin.reports.index')->with('status', 'Report scheduled.');
    }

    public function destroySchedule(ScheduledReport $scheduledReport): \Illuminate\Http\RedirectResponse
    {
        abort_unless($scheduledReport->institution_id === request()->user()->institution_id, 403);
        $scheduledReport->delete();

        Audit::record('report.schedule.delete', $scheduledReport, null, null, null);

        return redirect()->route('admin.reports.index')->with('status', 'Schedule removed.');
    }

    // ---------- Report runners ----------

    public function run(string $key, Request $request): array
    {
        $user = $request->user();
        $f = $this->filters($request);
        $inst = $user->institution_id;
        $campusIds = $this->scopedCampusIds($user);

        return match ($key) {
            'academic.students-by-class' => $this->studentsByClass($inst, $campusIds, $f),
            'academic.attendance-summary' => $this->attendanceSummary($inst, $campusIds, $f),
            'finance.fee-collection' => $this->feeCollection($inst, $campusIds, $f),
            'finance.invoice-aging' => $this->invoiceAging($inst, $campusIds, $f),
            'finance.expense-summary' => $this->expenseSummary($inst, $campusIds, $f),
            'finance.gateway-reconciliation' => $this->gatewayReconciliation($inst, $f),
            'hr.employee-directory' => $this->employeeDirectory($inst, $campusIds, $f),
            'hr.leave-summary' => $this->leaveSummary($inst, $campusIds, $f),
            'ops.library-circulation' => $this->libraryCirculation($inst, $f),
            'ops.hostel-occupancy' => $this->hostelOccupancy($inst),
            'ops.transport-allocations' => $this->transportAllocations($inst, $campusIds, $f),
            default => throw new \InvalidArgumentException('Unknown report'),
        };
    }

    private function studentsByClass(string $inst, $campusIds, array $f): array
    {
        $rows = DB::table('student_enrollments as e')
            ->join('classes as c', 'c.id', '=', 'e.class_id')
            ->join('campuses as cp', 'cp.id', '=', 'e.campus_id')
            ->where('e.status', 'active')
            ->when($campusIds !== null, fn ($q) => $q->whereIn('e.campus_id', $campusIds))
            ->when($f['campus_id'] ?? null, fn ($q, $v) => $q->where('e.campus_id', $v))
            ->when($f['academic_year_id'] ?? null, fn ($q, $v) => $q->where('e.academic_year_id', $v))
            ->groupBy('cp.name_en', 'c.name_en', 'c.sequence')
            ->orderBy('cp.name_en')->orderBy('c.sequence')
            ->select('cp.name_en as campus', 'c.name_en as class', DB::raw('COUNT(*) as students'))
            ->get();

        return ['columns' => ['Campus', 'Class', 'Students'], 'rows' => $rows->map(fn ($r) => [$r->campus, $r->class, $r->students])->all()];
    }

    private function attendanceSummary(string $inst, $campusIds, array $f): array
    {
        $rows = DB::table('student_attendance as a')
            ->join('attendance_sessions as s', 's.id', '=', 'a.session_id')
            ->whereIn('s.campus_id', $campusIds ?? \App\Models\Campus::where('institution_id', $inst)->pluck('id'))
            ->when($f['campus_id'] ?? null, fn ($q, $v) => $q->where('s.campus_id', $v))
            ->when($f['from'] ?? null, fn ($q, $v) => $q->whereDate('s.session_date', '>=', $v))
            ->when($f['to'] ?? null, fn ($q, $v) => $q->whereDate('s.session_date', '<=', $v))
            ->groupBy('s.session_date', 'a.status')
            ->orderBy('s.session_date')
            ->select('s.session_date', 'a.status', DB::raw('COUNT(*) as total'))
            ->get();

        return ['columns' => ['Date', 'Status', 'Count'], 'rows' => $rows->map(fn ($r) => [$r->session_date, $r->status, $r->total])->all()];
    }

    private function feeCollection(string $inst, $campusIds, array $f): array
    {
        $rows = DB::table('payments as p')
            ->leftJoin('payment_methods as m', 'm.id', '=', 'p.method_id')
            ->leftJoin('campuses as c', 'c.id', '=', 'p.campus_id')
            ->where('p.institution_id', $inst)->where('p.status', 'verified')
            ->when($campusIds !== null, fn ($q) => $q->whereIn('p.campus_id', $campusIds))
            ->when($f['campus_id'] ?? null, fn ($q, $v) => $q->where('p.campus_id', $v))
            ->when($f['from'] ?? null, fn ($q, $v) => $q->whereDate('p.received_at', '>=', $v))
            ->when($f['to'] ?? null, fn ($q, $v) => $q->whereDate('p.received_at', '<=', $v))
            ->groupBy('c.name_en', 'm.name_en')
            ->select('c.name_en as campus', 'm.name_en as method', DB::raw('COUNT(*) as payments'), DB::raw('SUM(p.amount_poisha) as total_poisha'))
            ->orderBy('c.name_en')->orderBy('m.name_en')->get();

        return ['columns' => ['Campus', 'Method', 'Payments', 'Total (BDT)'],
            'rows' => $rows->map(fn ($r) => [$r->campus ?? '—', $r->method ?? '—', $r->payments, Money::format((int) $r->total_poisha)])->all()];
    }

    private function gatewayReconciliation(string $inst, array $f): array
    {
        $rows = DB::table('payment_transactions')
            ->where('institution_id', $inst)
            ->whereNull('deleted_at')
            ->when($f['from'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($f['to'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->groupBy('gateway', 'status')
            ->select('gateway', 'status', DB::raw('COUNT(*) as count'), DB::raw('SUM(amount_poisha) as total_poisha'))
            ->orderBy('gateway')->orderBy('status')->get();

        $pivot = [];
        foreach ($rows as $r) {
            $pivot[$r->gateway][$r->status] = ['count' => (int) $r->count, 'total' => (int) $r->total_poisha];
        }

        $unsettled = DB::table('payment_transactions')
            ->where('institution_id', $inst)->where('status', 'paid')->whereNull('payment_id')->whereNull('deleted_at')
            ->select('gateway', DB::raw('COUNT(*) as count'))->groupBy('gateway')->pluck('count', 'gateway');

        $out = [];
        foreach ($pivot as $gateway => $statuses) {
            $paid = $statuses['paid']['total'] ?? 0;
            $refunded = $statuses['refunded']['total'] ?? 0;
            $out[] = [
                $gateway,
                $statuses['paid']['count'] ?? 0,
                Money::format($paid),
                Money::format($refunded),
                Money::format(max(0, $paid - $refunded)),
                $unsettled[$gateway] ?? 0,
                ($statuses['initiated']['count'] ?? 0) + ($statuses['pending']['count'] ?? 0),
                ($statuses['failed']['count'] ?? 0),
            ];
        }

        return ['columns' => ['Gateway', 'Paid txns', 'Collected (BDT)', 'Refunded (BDT)', 'Net (BDT)', 'Unsettled', 'Open', 'Failed'],
            'rows' => $out];
    }

    private function invoiceAging(string $inst, $campusIds, array $f): array
    {
        $rows = DB::table('invoices')
            ->leftJoin('campuses as c', 'c.id', '=', 'invoices.campus_id')
            ->where('invoices.institution_id', $inst)
            ->whereNull('invoices.deleted_at')
            ->when($campusIds !== null, fn ($q) => $q->whereIn('invoices.campus_id', $campusIds))
            ->when($f['campus_id'] ?? null, fn ($q, $v) => $q->where('invoices.campus_id', $v))
            ->when($f['from'] ?? null, fn ($q, $v) => $q->whereDate('invoices.issue_date', '>=', $v))
            ->when($f['to'] ?? null, fn ($q, $v) => $q->whereDate('invoices.issue_date', '<=', $v))
            ->groupBy('invoices.status', 'c.name_en')
            ->select('invoices.status', 'c.name_en as campus', DB::raw('COUNT(*) as count'), DB::raw('SUM(invoices.total_poisha) as total'), DB::raw('SUM(invoices.balance_poisha) as balance'))
            ->orderBy('c.name_en')->orderBy('invoices.status')->get();

        return ['columns' => ['Campus', 'Status', 'Invoices', 'Total (BDT)', 'Balance (BDT)'],
            'rows' => $rows->map(fn ($r) => [$r->campus ?? '—', $r->status, $r->count, Money::format((int) $r->total), Money::format((int) $r->balance)])->all()];
    }

    private function expenseSummary(string $inst, $campusIds, array $f): array
    {
        $rows = DB::table('expenses as e')
            ->leftJoin('expense_categories as ec', 'ec.id', '=', 'e.category_id')
            ->leftJoin('campuses as c', 'c.id', '=', 'e.campus_id')
            ->when($campusIds !== null, fn ($q) => $q->whereIn('e.campus_id', $campusIds))
            ->when($f['campus_id'] ?? null, fn ($q, $v) => $q->where('e.campus_id', $v))
            ->when($f['from'] ?? null, fn ($q, $v) => $q->whereDate('e.expense_date', '>=', $v))
            ->when($f['to'] ?? null, fn ($q, $v) => $q->whereDate('e.expense_date', '<=', $v))
            ->groupBy('c.name_en', 'ec.name_en', 'e.status')
            ->select('c.name_en as campus', 'ec.name_en as category', 'e.status', DB::raw('COUNT(*) as count'), DB::raw('SUM(e.amount_poisha) as total'))
            ->orderBy('c.name_en')->orderBy('ec.name_en')->get();

        return ['columns' => ['Campus', 'Category', 'Status', 'Count', 'Total (BDT)'],
            'rows' => $rows->map(fn ($r) => [$r->campus ?? '—', $r->category ?? 'Uncategorized', $r->status, $r->count, Money::format((int) $r->total)])->all()];
    }

    private function employeeDirectory(string $inst, $campusIds, array $f): array
    {
        $rows = DB::table('employees as e')
            ->join('users as u', 'u.id', '=', 'e.user_id')
            ->leftJoin('user_profiles as p', 'p.user_id', '=', 'u.id')
            ->leftJoin('designations as d', 'd.id', '=', 'e.designation_id')
            ->leftJoin('departments as dep', 'dep.id', '=', 'e.department_id')
            ->leftJoin('campuses as c', 'c.id', '=', 'e.campus_id')
            ->where('u.institution_id', $inst)->whereNull('e.deleted_at')
            ->when($campusIds !== null, fn ($q) => $q->whereIn('e.campus_id', $campusIds))
            ->when($f['campus_id'] ?? null, fn ($q, $v) => $q->where('e.campus_id', $v))
            ->orderBy('c.name_en')->orderBy('e.employee_no')
            ->select('e.employee_no', 'p.full_name_en as name', 'd.name_en as designation', 'dep.name_en as department', 'c.name_en as campus', 'e.status', 'e.joined_on')
            ->get();

        return ['columns' => ['Emp #', 'Name', 'Designation', 'Department', 'Campus', 'Status', 'Joined'],
            'rows' => $rows->map(fn ($r) => [$r->employee_no, $r->name ?? '—', $r->designation ?? '—', $r->department ?? '—', $r->campus ?? '—', $r->status, $r->joined_on ?? '—'])->all()];
    }

    private function leaveSummary(string $inst, $campusIds, array $f): array
    {
        $rows = DB::table('leave_applications as la')
            ->join('leave_types as lt', 'lt.id', '=', 'la.leave_type_id')
            ->join('employees as e', 'e.id', '=', 'la.employee_id')
            ->leftJoin('campuses as c', 'c.id', '=', 'e.campus_id')
            ->whereNull('e.deleted_at')
            ->when($campusIds !== null, fn ($q) => $q->whereIn('e.campus_id', $campusIds))
            ->when($f['campus_id'] ?? null, fn ($q, $v) => $q->where('e.campus_id', $v))
            ->when($f['from'] ?? null, fn ($q, $v) => $q->whereDate('la.from_date', '>=', $v))
            ->when($f['to'] ?? null, fn ($q, $v) => $q->whereDate('la.to_date', '<=', $v))
            ->groupBy('lt.name_en', 'la.status', 'c.name_en')
            ->select('lt.name_en as type', 'la.status', 'c.name_en as campus', DB::raw('COUNT(*) as count'), DB::raw('SUM(DATEDIFF(la.to_date, la.from_date) + 1) as days'))
            ->orderBy('lt.name_en')->orderBy('la.status')->get();

        return ['columns' => ['Leave type', 'Status', 'Campus', 'Applications', 'Days'],
            'rows' => $rows->map(fn ($r) => [$r->type, $r->status, $r->campus ?? '—', $r->count, $r->days])->all()];
    }

    private function libraryCirculation(string $inst, array $f): array
    {
        $rows = DB::table('book_issues')
            ->where('institution_id', $inst)
            ->when($f['from'] ?? null, fn ($q, $v) => $q->whereDate('issued_at', '>=', $v))
            ->when($f['to'] ?? null, fn ($q, $v) => $q->whereDate('issued_at', '<=', $v))
            ->groupBy('status')
            ->select('status', DB::raw('COUNT(*) as count'))
            ->orderBy('status')->get();

        $fines = DB::table('library_fines')
            ->where('institution_id', $inst)
            ->when($f['from'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($f['to'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->groupBy('status')
            ->select('status', DB::raw('COUNT(*) as count'), DB::raw('SUM(amount_poisha) as total'))
            ->get()->keyBy('status');

        $out = [];
        foreach ($rows as $r) {
            $out[] = ['Issues — '.ucfirst($r->status), $r->count, ''];
        }
        foreach ($fines as $status => $f2) {
            $out[] = ['Fines — '.ucfirst($status), $f2->count, Money::format((int) $f2->total)];
        }

        return ['columns' => ['Metric', 'Count', 'Amount (BDT)'], 'rows' => $out];
    }

    private function hostelOccupancy(string $inst): array
    {
        $rows = DB::table('hostels as h')
            ->leftJoin('hostel_buildings as b', 'b.hostel_id', '=', 'h.id')
            ->leftJoin('hostel_rooms as r', 'r.hostel_building_id', '=', 'b.id')
            ->leftJoin('hostel_beds as bed', 'bed.hostel_room_id', '=', 'r.id')
            ->where('h.institution_id', $inst)
            ->whereNull('h.deleted_at')
            ->groupBy('h.id', 'h.code', 'h.name_en')
            ->select('h.code', 'h.name_en', DB::raw('COUNT(DISTINCT bed.id) as total_beds'),
                DB::raw("SUM(CASE WHEN bed.status = 'occupied' THEN 1 ELSE 0 END) as occupied"))
            ->orderBy('h.code')->get();

        return ['columns' => ['Hostel', 'Name', 'Total beds', 'Occupied', 'Vacant'],
            'rows' => $rows->map(fn ($r) => [$r->code, $r->name_en, $r->total_beds, $r->occupied, $r->total_beds - $r->occupied])->all()];
    }

    private function transportAllocations(string $inst, $campusIds, array $f): array
    {
        $rows = DB::table('student_transport_allocations as a')
            ->join('transport_routes as r', 'r.id', '=', 'a.transport_route_id')
            ->where('a.institution_id', $inst)->whereNull('a.deleted_at')
            ->when($campusIds !== null, fn ($q) => $q->whereIn('r.campus_id', $campusIds))
            ->when($f['campus_id'] ?? null, fn ($q, $v) => $q->where('r.campus_id', $v))
            ->when($f['from'] ?? null, fn ($q, $v) => $q->whereDate('a.allocated_on', '>=', $v))
            ->when($f['to'] ?? null, fn ($q, $v) => $q->whereDate('a.allocated_on', '<=', $v))
            ->groupBy('r.code', 'r.name_en', 'a.status')
            ->select('r.code', 'r.name_en', 'a.status', DB::raw('COUNT(*) as count'), DB::raw('SUM(a.monthly_fee_poisha) as fees'))
            ->orderBy('r.code')->orderBy('a.status')->get();

        return ['columns' => ['Route', 'Name', 'Status', 'Students', 'Monthly fees (BDT)'],
            'rows' => $rows->map(fn ($r) => [$r->code, $r->name_en, $r->status, $r->count, Money::format((int) $r->fees)])->all()];
    }

    // ---------- Helpers ----------

    private function reportOrFail(string $key): array
    {
        abort_unless(isset(self::REPORTS[$key]), 404);

        return self::REPORTS[$key];
    }

    private function filters(Request $request): array
    {
        return $request->validate([
            'campus_id' => ['nullable', 'string', 'exists:campuses,id'],
            'academic_year_id' => ['nullable', 'string', 'exists:academic_years,id'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);
    }

    private function scopedCampusIds($user)
    {
        return $this->scope->applyTo(Campus::query(), $user, $user->institution_id)->pluck('id');
    }

    private function campusOptions($user)
    {
        return $this->scope->applyTo(Campus::query(), $user, $user->institution_id)
            ->orderBy('code')->get(['id', 'code', 'name_en']);
    }
}
