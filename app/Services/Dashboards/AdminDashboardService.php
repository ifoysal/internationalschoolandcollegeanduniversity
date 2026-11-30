<?php

namespace App\Services\Dashboards;

use App\Models\AdmissionApplication;
use App\Models\Announcement;
use App\Models\AuditLog;
use App\Models\Campus;
use App\Models\Employee;
use App\Models\LeaveApplication;
use App\Models\StudentEnrollment;
use App\Models\User;
use App\Services\CampusScopeService;

/**
 * Builds the data for the admin-family dashboard. Every query is constrained
 * to the user's campus scope (CampusScopeService); unrestricted admins see
 * institution-wide aggregates.
 */
class AdminDashboardService
{
    public function __construct(private CampusScopeService $campusScope) {}

    /**
     * @return array{kpis: array<int, array{label: string, value: int|string, icon: string, route: ?string}>, attention: array<int, array{label: string, count: int, route: ?string}>, activity: \Illuminate\Database\Eloquent\Collection<int, AuditLog>, quickActions: array<int, array{label: string, route: string, icon: string}>}
     */
    public function data(User $user): array
    {
        $campusIds = $this->campusScope->campusIdsFor($user);

        return [
            'kpis' => $this->kpis($user, $campusIds),
            'attention' => $this->attentionItems($user, $campusIds),
            'activity' => $this->recentActivity($user, $campusIds),
            'quickActions' => $this->quickActions($user),
        ];
    }

    private function kpis(User $user, ?array $campusIds): array
    {
        $campusQuery = Campus::query();
        $this->campusScope->applyTo($campusQuery, $user);
        $campusCount = $campusQuery->count();

        $activeStudents = StudentEnrollment::query()
            ->where('status', 'active')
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

    private function attentionItems(User $user, ?array $campusIds): array
    {
        $pendingAdmissions = AdmissionApplication::query()
            ->where('status', 'submitted')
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
            $items[] = ['label' => 'portal.dashboard.attention.pending_leave', 'count' => $pendingLeave, 'route' => null];
        }

        return $items;
    }

    private function recentActivity(User $user, ?array $campusIds)
    {
        return AuditLog::query()
            ->with('actor:id,name')
            ->when($campusIds !== null, fn ($q) => $q->where(fn ($w) => $w->whereIn('campus_id', $campusIds)->orWhereNull('campus_id')))
            ->latest('created_at')
            ->limit(10)
            ->get();
    }

    private function quickActions(User $user): array
    {
        $actions = [
            ['label' => 'portal.dashboard.actions.new_student', 'route' => 'admin.students.create', 'permission' => 'students.manage', 'icon' => 'mortarboard'],
            ['label' => 'portal.dashboard.actions.new_user', 'route' => 'admin.users.create', 'permission' => 'users.create', 'icon' => 'person-plus'],
            ['label' => 'portal.dashboard.actions.new_campus', 'route' => 'admin.campuses.create', 'permission' => 'campus.create', 'icon' => 'building'],
            ['label' => 'portal.dashboard.actions.new_announcement', 'route' => 'admin.announcements.create', 'permission' => 'announcements.manage', 'icon' => 'megaphone'],
        ];

        return array_values(array_filter($actions, function ($a) use ($user) {
            return $user->hasPermission($a['permission']) && \Illuminate\Support\Facades\Route::has($a['route']);
        }));
    }

    private function scopeCampusColumn($query, ?array $campusIds): void
    {
        if ($campusIds !== null) {
            $query->whereIn('campus_id', $campusIds);
        }
    }
}
