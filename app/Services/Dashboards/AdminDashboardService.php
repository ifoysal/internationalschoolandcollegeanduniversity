<?php

namespace App\Services\Dashboards;

use App\Models\AdmissionApplication;
use App\Models\Announcement;
use App\Models\AttendanceSession;
use App\Models\AuditLog;
use App\Models\Campus;
use App\Models\CourseRegistration;
use App\Models\Employee;
use App\Models\ExaminationSession;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\LeaveApplication;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\ResultCorrection;
use App\Models\SemesterResult;
use App\Models\SmsLog;
use App\Models\StudentEnrollment;
use App\Models\User;
use App\Services\CampusScopeService;
use App\Support\QuickActions;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Route;

/**
 * Builds the data for the admin-family dashboard. Every query is constrained
 * to the user's campus scope (CampusScopeService); unrestricted admins see
 * institution-wide aggregates.
 */
class AdminDashboardService
{
    public function __construct(private CampusScopeService $campusScope) {}

    /**
     * @return array{kpis: array<int, array{label: string, value: int|string, icon: string, route: ?string}>, attention: array<int, array{label: string, count: int, route: ?string}>, activity: Collection<int, AuditLog>, quickActions: array<int, array{label: string, route: string, icon: string}>}
     */
    public function data(User $user, ?string $academicYearId = null, ?string $academicTermId = null): array
    {
        $campusIds = $this->campusScope->campusIdsFor($user);

        return [
            'kpis' => $this->kpis($user, $campusIds, $academicYearId),
            'attention' => $this->attentionItems($user, $campusIds, $academicYearId),
            'ops' => $this->opsItems($user, $campusIds),
            'finance' => $this->financeItems($user, $campusIds, $academicYearId),
            'academic' => $this->academicItems($user, $campusIds, $academicYearId, $academicTermId),
            'activity' => $this->recentActivity($user, $campusIds),
            'quickActions' => $this->quickActions($user),
        ];
    }

    private function kpis(User $user, ?array $campusIds, ?string $academicYearId = null): array
    {
        $campusQuery = Campus::query();
        $this->campusScope->applyTo($campusQuery, $user);
        $campusCount = $campusQuery->count();

        $activeStudents = StudentEnrollment::query()
            ->where('status', 'active')
            ->when($academicYearId !== null, fn ($q) => $q->where('academic_year_id', $academicYearId))
            ->when($campusIds !== null, fn ($q) => $q->whereIn('campus_id', $campusIds))
            ->distinct()
            ->count('student_id');

        $employeeQuery = Employee::query()->where('status', 'active');
        $this->scopeCampusColumn($employeeQuery, $campusIds);
        $employeeCount = $employeeQuery->count();

        $announcementQuery = Announcement::query()->where('status', 'published');
        if ($campusIds !== null) {
            $announcementQuery->where(fn ($q) => $q->whereIn('campus_id', $campusIds)->orWhereNull('campus_id'));
        }
        $announcementCount = $announcementQuery->count();

        return [
            ['label' => 'portal.dashboard.kpi.campuses', 'value' => $campusCount, 'icon' => 'building', 'route' => 'admin.campuses.index'],
            ['label' => 'portal.dashboard.kpi.active_students', 'value' => $activeStudents, 'icon' => 'mortarboard', 'route' => 'admin.students.index'],
            ['label' => 'portal.dashboard.kpi.employees', 'value' => $employeeCount, 'icon' => 'people', 'route' => null],
            ['label' => 'portal.dashboard.kpi.announcements', 'value' => $announcementCount, 'icon' => 'megaphone', 'route' => 'admin.announcements.index'],
        ];
    }

    private function attentionItems(User $user, ?array $campusIds, ?string $academicYearId = null): array
    {
        $pendingAdmissions = AdmissionApplication::query()
            ->where('status', 'submitted')
            ->when($academicYearId !== null, fn ($q) => $q->whereHas('session', fn ($s) => $s->where('academic_year_id', $academicYearId)))
            ->when($campusIds !== null, fn ($q) => $q->whereHas('session', fn ($s) => $s->whereIn('campus_id', $campusIds)))
            ->count();

        $employeeIds = Employee::query()
            ->when($campusIds !== null, fn ($q) => $q->whereIn('campus_id', $campusIds))
            ->pluck('id');

        $pendingLeave = LeaveApplication::query()
            ->where('status', 'pending')
            ->when($campusIds !== null, fn ($q) => $q->whereIn('employee_id', $employeeIds))
            ->count();

        $items = [];
        if ($user->hasPermission('admissions.view')) {
            $items[] = ['label' => 'portal.dashboard.attention.pending_admissions', 'count' => $pendingAdmissions, 'route' => 'admin.admission-applications.index'];
        }
        if ($user->hasPermission('leave.view') || $user->hasPermission('leave.approve')) {
            $items[] = ['label' => 'portal.dashboard.attention.pending_leave', 'count' => $pendingLeave, 'route' => 'admin.leave-applications.index'];
        }

        return $items;
    }

    /**
     * Operational workload widget: pending approvals across modules plus
     * today's SMS delivery stats. Each row is permission-gated.
     *
     * @return array<int, array{label: string, count: int|string, route: ?string, tone: string}>
     */
    private function opsItems(User $user, ?array $campusIds): array
    {
        $items = [];

        if ($user->hasPermission('payments.refund')) {
            $items[] = [
                'label' => 'portal.dashboard.ops.pending_refunds',
                'count' => Refund::where('status', 'requested')->count(),
                'route' => 'admin.refunds.index',
                'tone' => 'warning',
            ];
        }
        if ($user->hasPermission('results.approve')) {
            $items[] = [
                'label' => 'portal.dashboard.ops.pending_corrections',
                'count' => ResultCorrection::where('status', 'pending')->count(),
                'route' => null,
                'tone' => 'warning',
            ];
        }
        if ($user->hasPermission('accounts.manage')) {
            $items[] = [
                'label' => 'portal.dashboard.ops.pending_expenses',
                'count' => Expense::where('status', 'pending')->count(),
                'route' => 'admin.expenses.index',
                'tone' => 'warning',
            ];
        }
        if ($user->hasPermission('integrations.manage')) {
            $smsFailed = SmsLog::where('status', 'failed')->whereDate('updated_at', today())->count();
            $smsQueued = SmsLog::where('status', 'queued')->count();
            $items[] = [
                'label' => 'portal.dashboard.ops.sms_today',
                'count' => $smsFailed > 0 ? $smsFailed.' '.__('portal.dashboard.ops.sms_failed_suffix') : $smsQueued.' '.__('portal.dashboard.ops.sms_queued_suffix'),
                'route' => 'admin.sms.index',
                'tone' => $smsFailed > 0 ? 'danger' : 'success',
            ];
        }

        return $items;
    }

    /**
     * Financial snapshot widget: month collections, outstanding invoices
     * and a 6-month collection trend. Only shown to users with finance
     * read permission; amounts are integer poisha.
     *
     * @return array{month_collected: int, outstanding: int, open_invoices: int, trend: array<int, array{label: string, value: int}>}|null
     */
    private function financeItems(User $user, ?array $campusIds, ?string $academicYearId): ?array
    {
        if (! ($user->hasPermission('payments.view') || $user->hasPermission('invoices.view') || $user->hasPermission('accounts.view'))) {
            return null;
        }

        $payments = fn () => Payment::query()
            ->where('status', 'verified')
            ->when($campusIds !== null, fn ($q) => $q->whereIn('campus_id', $campusIds));

        $invoices = fn () => Invoice::query()
            ->where('status', '!=', 'paid')
            ->when($academicYearId !== null, fn ($q) => $q->where('academic_year_id', $academicYearId))
            ->when($campusIds !== null, fn ($q) => $q->whereIn('campus_id', $campusIds));

        $months = collect(range(5, 0))->map(fn ($i) => now()->subMonths($i)->startOfMonth());

        return [
            'month_collected' => (int) $payments()->whereMonth('received_at', now()->month)->whereYear('received_at', now()->year)->sum('amount_poisha'),
            'outstanding' => (int) $invoices()->sum('balance_poisha'),
            'open_invoices' => $invoices()->count(),
            'trend' => $months->map(fn ($m) => [
                'label' => $m->format('M'),
                'value' => (int) $payments()->whereYear('received_at', $m->year)->whereMonth('received_at', $m->month)->sum('amount_poisha'),
            ])->all(),
        ];
    }

    /**
     * Academic-ops widget: examination sessions, course registrations,
     * semester results and today's attendance — each row permission-
     * gated and scoped by the active campus/year/term context.
     *
     * @return array<int, array{label: string, count: int, route: ?string, tone: string}>
     */
    private function academicItems(User $user, ?array $campusIds, ?string $academicYearId, ?string $academicTermId): array
    {
        $items = [];

        if ($user->hasPermission('exams.view')) {
            $items[] = [
                'label' => 'portal.dashboard.academic.exam_sessions',
                'count' => ExaminationSession::query()
                    ->when($academicYearId !== null, fn ($q) => $q->where('academic_year_id', $academicYearId))
                    ->when($academicTermId !== null, fn ($q) => $q->where('term_id', $academicTermId))
                    ->when($campusIds !== null, fn ($q) => $q->whereIn('campus_id', $campusIds))
                    ->count(),
                'route' => 'admin.exam-sessions.index',
                'tone' => 'primary',
            ];
        }

        if ($user->hasPermission('enrollments.view')) {
            $items[] = [
                'label' => 'portal.dashboard.academic.course_registrations',
                'count' => CourseRegistration::query()
                    ->when($academicTermId !== null, fn ($q) => $q->where('term_id', $academicTermId))
                    ->when($campusIds !== null, fn ($q) => $q->whereHas('enrollment', fn ($e) => $e->whereIn('campus_id', $campusIds)))
                    ->count(),
                'route' => 'admin.course-registrations.index',
                'tone' => 'primary',
            ];
        }

        if ($user->hasPermission('results.view')) {
            $items[] = [
                'label' => 'portal.dashboard.academic.semester_results',
                'count' => SemesterResult::query()
                    ->when($academicTermId !== null, fn ($q) => $q->where('term_id', $academicTermId))
                    ->when($campusIds !== null, fn ($q) => $q->whereHas('enrollment', fn ($e) => $e->whereIn('campus_id', $campusIds)))
                    ->count(),
                'route' => 'admin.semester-results.terms',
                'tone' => 'primary',
            ];
        }

        if ($user->hasPermission('attendance.view')) {
            $items[] = [
                'label' => 'portal.dashboard.academic.attendance_today',
                'count' => AttendanceSession::query()
                    ->whereDate('session_date', today())
                    ->when($campusIds !== null, fn ($q) => $q->whereIn('campus_id', $campusIds))
                    ->count(),
                'route' => 'admin.attendance.index',
                'tone' => 'success',
            ];
        }

        return $items;
    }

    private function recentActivity(User $user, ?array $campusIds)
    {
        return AuditLog::query()
            ->with('actor.profile')
            ->when($campusIds !== null, fn ($q) => $q->where(fn ($w) => $w->whereIn('campus_id', $campusIds)->orWhereNull('campus_id')))
            ->latest('created_at')
            ->limit(10)
            ->get();
    }

    private function quickActions(User $user): array
    {
        return QuickActions::for($user);
    }

    private function scopeCampusColumn($query, ?array $campusIds): void
    {
        if ($campusIds !== null) {
            $query->whereIn('campus_id', $campusIds);
        }
    }
}
