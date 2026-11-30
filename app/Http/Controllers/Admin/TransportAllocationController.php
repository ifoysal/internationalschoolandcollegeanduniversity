<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TransportAllocationRequest;
use App\Models\Institution;
use App\Models\Student;
use App\Models\StudentTransportAllocation;
use App\Models\TransportRoute;
use App\Models\TransportStop;
use App\Models\Vehicle;
use App\Support\Audit;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TransportAllocationController extends Controller
{
    public function index(): View
    {
        $allocations = StudentTransportAllocation::with(['student.user.profile', 'route', 'stop', 'vehicle'])
            ->when(request('status'), fn ($q, $status) => $q->where('status', $status))
            ->when(request('route'), fn ($q, $routeId) => $q->where('transport_route_id', $routeId))
            ->latest('allocated_on')
            ->paginate(25)
            ->withQueryString();

        return view('admin.transport-allocations.index', [
            'allocations' => $allocations,
            'routes' => TransportRoute::where('status', 'active')->orderBy('code')->get(),
            'students' => Student::with('user.profile')->orderBy('student_no')->limit(500)->get(),
            'vehicles' => Vehicle::where('status', 'active')->orderBy('vehicle_no')->get(),
        ]);
    }

    public function store(TransportAllocationRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['monthly_fee_poisha'] = Money::toPoisha($data['monthly_fee'] ?? 0) ?: null;
        unset($data['monthly_fee']);

        $allocation = StudentTransportAllocation::create($data + [
            'institution_id' => Institution::value('id'),
        ]);

        Audit::record('transport_allocation.create', $allocation, null, $allocation->only(['student_id', 'transport_route_id', 'status']), null);

        return redirect()->route('admin.transport-allocations.index')->with('status', 'Allocation created.');
    }

    public function update(TransportAllocationRequest $request, StudentTransportAllocation $allocation): RedirectResponse
    {
        $old = $allocation->only(['transport_route_id', 'transport_stop_id', 'vehicle_id', 'status', 'ends_on']);
        $data = $request->validated();
        if (empty($data['student_id'])) {
            unset($data['student_id']);
        }
        $data['monthly_fee_poisha'] = Money::toPoisha($data['monthly_fee'] ?? 0) ?: null;
        unset($data['monthly_fee']);

        $allocation->update($data);

        Audit::record('transport_allocation.update', $allocation, $old, $allocation->only(array_keys($old)), null);

        return redirect()->route('admin.transport-allocations.index')->with('status', 'Allocation updated.');
    }

    public function destroy(StudentTransportAllocation $allocation): RedirectResponse
    {
        $allocation->delete();

        Audit::record('transport_allocation.delete', $allocation, $allocation->only(['student_id']), null, null);

        return redirect()->route('admin.transport-allocations.index')->with('status', 'Allocation removed.');
    }
}
