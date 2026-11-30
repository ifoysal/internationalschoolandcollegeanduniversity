<?php

namespace App\Http\Controllers\SelfService;

use App\Http\Controllers\Controller;
use App\Models\LeaveApplication;
use App\Services\SelfServiceService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MeController extends Controller
{
    public function __construct(private SelfServiceService $selfService) {}

    public function dashboard(Request $request): View
    {
        return view('self.dashboard', [
            'user' => $request->user()->loadMissing('profile'),
            'data' => $this->selfService->data($request->user()),
        ]);
    }

    public function applyLeave(Request $request): RedirectResponse
    {
        $user = $request->user();

        $employee = \App\Models\Employee::query()
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->firstOrFail();

        $data = $request->validate([
            'leave_type_id' => ['required', 'exists:leave_types,id'],
            'from_date' => ['required', 'date'],
            'to_date' => ['required', 'date', 'after_or_equal:from_date'],
            'reason' => ['nullable', 'string', 'max:2000'],
        ]);

        // Leave type must be institution-wide or belong to the employee's campus.
        \App\Models\LeaveType::query()
            ->whereKey($data['leave_type_id'])
            ->where(fn ($q) => $q->whereNull('campus_id')->orWhere('campus_id', $employee->campus_id))
            ->firstOrFail();

        $application = LeaveApplication::create($data + [
            'applicant_user_id' => $user->id,
            'employee_id' => $employee->id,
            'status' => 'pending',
        ]);

        Audit::record('leave.apply', $application, null, $application->only(['employee_id', 'leave_type_id', 'from_date', 'to_date', 'status']), $employee->campus_id);

        return redirect()->route('self.dashboard')->with('status', __('portal.self.leave_submitted'));
    }
}
