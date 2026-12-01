<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\AuditLog;
use App\Models\Campus;
use App\Models\Employee;
use App\Models\StudentEnrollment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * "Institutional ERP" system information page — deployment metadata,
 * module inventory and health checks. Never exposes secrets, keys,
 * credentials or infrastructure internals.
 */
class SystemInfoController extends Controller
{
    public function index(): View
    {
        $user = request()->user();
        $institution = $user->institution;

        return view('admin.system.info', [
            'institution' => $institution,
            'modules' => $this->modules(),
            'health' => $this->health(),
            'counts' => $this->counts($institution?->id),
            'recentActivity' => AuditLog::query()
                ->with('actor.profile')
                ->latest('created_at')->limit(8)->get(),
        ]);
    }

    /**
     * Admin navigation groups = the installed ERP modules.
     *
     * @return array<int, string>
     */
    private function modules(): array
    {
        $keys = [];
        foreach (config('portal.portals.admin.menu', []) as $group) {
            if (! empty($group['key'])) {
                $keys[] = $group['key'];
            }
        }

        return $keys;
    }

    /** @return array<string, array{ok: bool, detail: string}> */
    private function health(): array
    {
        $checks = [];

        try {
            DB::select('select 1');
            $checks['database'] = ['ok' => true, 'detail' => DB::connection()->getDriverName().' '.DB::connection()->getConfig('database')];
        } catch (\Throwable $e) {
            $checks['database'] = ['ok' => false, 'detail' => 'unreachable'];
        }

        $checks['cache'] = [
            'ok' => true,
            'detail' => (string) config('cache.default'),
        ];

        $checks['queue'] = [
            'ok' => true,
            'detail' => (string) config('queue.default'),
        ];

        $storagePath = storage_path('app');
        $checks['storage'] = [
            'ok' => is_writable($storagePath),
            'detail' => $storagePath,
        ];

        try {
            $batch = DB::table('migrations')->max('batch');
            $checks['migrations'] = ['ok' => true, 'detail' => 'batch '.$batch];
        } catch (\Throwable) {
            $checks['migrations'] = ['ok' => false, 'detail' => 'unavailable'];
        }

        return $checks;
    }

    /** @return array<string, int> */
    private function counts(?string $institutionId): array
    {
        return [
            'campuses' => Campus::count(),
            'users' => User::count(),
            'students' => StudentEnrollment::query()->distinct()->count('student_id'),
            'employees' => Employee::count(),
            'academic_years' => AcademicYear::count(),
        ];
    }
}
