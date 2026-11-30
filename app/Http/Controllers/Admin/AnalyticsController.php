<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campus;
use App\Models\Employee;
use App\Models\Invoice;
use App\Models\StudentAttendance;
use App\Models\StudentEnrollment;
use App\Services\CampusScopeService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    public function __construct(private CampusScopeService $scope) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $inst = $user->institution_id;
        $campusIds = $this->scope->campusIdsFor($user);
        $campusFilter = $request->query('campus_id');

        $months = collect(range(5, 0))->map(fn ($i) => now()->subMonths($i)->startOfMonth());

        // --- Monthly series (portable whereYear/whereMonth) ---
        $enrollments = $months->map(fn ($m) => $this->countEnrollments($inst, $campusIds, $campusFilter, $m))->all();
        $collections = $months->map(fn ($m) => $this->sumCollections($inst, $campusIds, $campusFilter, $m))->all();
        $attendance = $months->map(fn ($m) => $this->attendanceRate($inst, $campusIds, $campusFilter, $m))->all();

        // --- KPI cards ---
        $activeStudents = StudentEnrollment::where('status', 'active')
            ->whereHas('campus', fn ($q) => $q->where('institution_id', $inst))
            ->when($campusIds !== null, fn ($q) => $q->whereIn('campus_id', $campusIds))
            ->when($campusFilter, fn ($q) => $q->where('campus_id', $campusFilter))
            ->count();

        $employees = Employee::where('status', 'active')
            ->whereHas('campus', fn ($q) => $q->where('institution_id', $inst))->count();

        $outstanding = Invoice::where('institution_id', $inst)
            ->where('status', '!=', 'paid')
            ->whereNull('deleted_at')
            ->when($campusIds !== null, fn ($q) => $q->whereIn('campus_id', $campusIds))
            ->when($campusFilter, fn ($q) => $q->where('campus_id', $campusFilter))
            ->sum('balance_poisha');

        $thisMonthCollections = $this->sumCollections($inst, $campusIds, $campusFilter, now()->startOfMonth());

        return view('admin.analytics.index', [
            'months' => $months->map(fn ($m) => $m->format('M Y'))->all(),
            'enrollments' => $enrollments,
            'collections' => $collections,
            'attendance' => $attendance,
            'kpis' => [
                ['label' => __('portal.analytics.kpi_students'), 'value' => $activeStudents, 'icon' => 'mortarboard'],
                ['label' => __('portal.analytics.kpi_employees'), 'value' => $employees, 'icon' => 'people'],
                ['label' => __('portal.analytics.kpi_collections_month'), 'value' => \App\Support\Money::format($thisMonthCollections), 'icon' => 'cash-stack'],
                ['label' => __('portal.analytics.kpi_outstanding'), 'value' => \App\Support\Money::format((int) $outstanding), 'icon' => 'receipt'],
            ],
            'campuses' => Campus::where('institution_id', $inst)->where('status', 'active')->orderBy('name_en')->get(),
            'campusFilter' => $campusFilter,
        ]);
    }

    private function countEnrollments(string $inst, ?array $campusIds, ?string $campusFilter, Carbon $month): int
    {
        return StudentEnrollment::whereHas('campus', fn ($q) => $q->where('institution_id', $inst))
            ->whereYear('created_at', $month->year)->whereMonth('created_at', $month->month)
            ->when($campusIds !== null, fn ($q) => $q->whereIn('campus_id', $campusIds))
            ->when($campusFilter, fn ($q) => $q->where('campus_id', $campusFilter))
            ->count();
    }

    private function sumCollections(string $inst, ?array $campusIds, ?string $campusFilter, Carbon $month): int
    {
        return (int) DB::table('payments')
            ->where('institution_id', $inst)->where('status', 'verified')
            ->whereYear('received_at', $month->year)->whereMonth('received_at', $month->month)
            ->when($campusIds !== null, fn ($q) => $q->whereIn('campus_id', $campusIds))
            ->when($campusFilter, fn ($q) => $q->where('campus_id', $campusFilter))
            ->sum('amount_poisha');
    }

    private function attendanceRate(string $inst, ?array $campusIds, ?string $campusFilter, Carbon $month): ?float
    {
        $rows = StudentAttendance::query()
            ->join('attendance_sessions as s', 'student_attendance.session_id', '=', 's.id')
            ->join('campuses as cp', 's.campus_id', '=', 'cp.id')
            ->where('cp.institution_id', $inst)
            ->whereYear('s.session_date', $month->year)->whereMonth('s.session_date', $month->month)
            ->when($campusIds !== null, fn ($q) => $q->whereIn('s.campus_id', $campusIds))
            ->when($campusFilter, fn ($q) => $q->where('s.campus_id', $campusFilter))
            ->select('student_attendance.status', DB::raw('COUNT(*) as c'))
            ->groupBy('student_attendance.status')
            ->pluck('c', 'status');

        $attended = ($rows['present'] ?? 0) + ($rows['late'] ?? 0);
        $total = $rows->sum() - ($rows['excused'] ?? 0);

        return $total > 0 ? round($attended / $total * 100, 1) : null;
    }
}
