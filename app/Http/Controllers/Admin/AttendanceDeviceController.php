<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AttendanceDevice;
use App\Models\AttendanceImportLog;
use App\Models\Campus;
use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Services\CampusScopeService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AttendanceDeviceController extends Controller
{
    public const DEVICE_TYPES = ['biometric', 'rfid', 'manual', 'api', 'other'];

    public const IMPORT_STATUSES = ['present', 'absent', 'leave', 'holiday', 'half_day'];

    public function __construct(private CampusScopeService $scope) {}

    public function index(): View
    {
        $campusIds = $this->scopedCampuses(request()->user())->pluck('id');

        return view('admin.attendance-devices.index', [
            'devices' => AttendanceDevice::whereIn('campus_id', $campusIds)
                ->with('campus')->orderBy('created_at')->get(),
            'logs' => AttendanceImportLog::whereIn('campus_id', $campusIds)
                ->with(['device', 'importedBy'])->orderByDesc('created_at')->limit(20)->get(),
            'campuses' => $this->scopedCampuses(request()->user())->orderBy('code')->get(['id', 'code', 'name_en']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'campus_id' => ['required', 'string'],
            'device_type' => ['required', Rule::in(self::DEVICE_TYPES)],
            'vendor' => ['nullable', 'string', 'max:100'],
            'identifier' => ['nullable', 'string', 'max:100'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $this->assertCampusAllowed($data['campus_id']);

        $device = AttendanceDevice::create($data);
        Audit::record('attendance_device.create', $device, null, $device->only(['campus_id', 'device_type', 'identifier']), $device->campus_id);

        return redirect()->route('admin.attendance-devices.index')->with('status', 'Device registered.');
    }

    public function update(Request $request, AttendanceDevice $attendanceDevice): RedirectResponse
    {
        $this->assertDeviceCampus($attendanceDevice);

        $data = $request->validate([
            'device_type' => ['required', Rule::in(self::DEVICE_TYPES)],
            'vendor' => ['nullable', 'string', 'max:100'],
            'identifier' => ['nullable', 'string', 'max:100'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $attendanceDevice->update($data);
        Audit::record('attendance_device.update', $attendanceDevice, null, $data, $attendanceDevice->campus_id);

        return redirect()->route('admin.attendance-devices.index')->with('status', 'Device updated.');
    }

    /**
     * Import employee attendance punches. Payload is CSV text, one row per
     * line: employee_no,date,in_at,out_at,status  (times/status optional).
     */
    public function import(Request $request, AttendanceDevice $attendanceDevice): RedirectResponse
    {
        $this->assertDeviceCampus($attendanceDevice);

        $data = $request->validate([
            'payload' => ['required', 'string', 'max:200000'],
        ]);

        $lines = array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $data['payload'])));
        $processed = 0;
        $skipped = 0;

        DB::transaction(function () use ($lines, $attendanceDevice, &$processed, &$skipped) {
            $employees = Employee::where('campus_id', $attendanceDevice->campus_id)
                ->whereIn('employee_no', collect($lines)
                    ->map(fn ($l) => str_getcsv($l)[0] ?? '')->filter()->all())
                ->get()->keyBy('employee_no');

            foreach ($lines as $line) {
                $cols = str_getcsv($line);
                if (count($cols) < 2) {
                    $skipped++;
                    continue;
                }
                [$employeeNo, $date, $inAt, $outAt, $status] = array_pad($cols, 5, null);
                $employee = $employees->get(trim($employeeNo));
                if (! $employee || ! strtotime($date)) {
                    $skipped++;
                    continue;
                }
                $status = in_array($status, self::IMPORT_STATUSES, true) ? $status : 'present';

                $record = EmployeeAttendance::where('employee_id', $employee->id)
                    ->whereDate('date', $date)->first()
                    ?? new EmployeeAttendance(['employee_id' => $employee->id, 'date' => $date]);
                $record->fill([
                    'in_at' => $inAt ?: null,
                    'out_at' => $outAt ?: null,
                    'status' => $status,
                ])->save();
                $processed++;
            }
        });

        $log = AttendanceImportLog::create([
            'device_id' => $attendanceDevice->id,
            'campus_id' => $attendanceDevice->campus_id,
            'imported_by' => $request->user()->id,
            'payload_ref' => 'inline',
            'rows_count' => $processed,
            'status' => $skipped > 0 ? 'partial' : 'processed',
        ]);

        Audit::record('attendance_device.import', $log, null, ['rows' => $processed, 'skipped' => $skipped], $attendanceDevice->campus_id);

        return redirect()->route('admin.attendance-devices.index')
            ->with('status', "Import complete: {$processed} row(s) processed, {$skipped} skipped.");
    }

    private function scopedCampuses($user)
    {
        return $this->scope->applyTo(Campus::query(), $user, $user->institution_id);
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

    private function assertDeviceCampus(AttendanceDevice $device): void
    {
        $this->assertCampusAllowed($device->campus_id);
    }
}
