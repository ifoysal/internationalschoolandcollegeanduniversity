<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\VehicleRequest;
use App\Models\Campus;
use App\Models\Institution;
use App\Models\Vehicle;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class VehicleController extends Controller
{
    public function index(): View
    {
        $vehicles = Vehicle::with('campus')
            ->when(request('q'), fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('vehicle_no', 'like', "%{$term}%")
                ->orWhere('registration_no', 'like', "%{$term}%")
                ->orWhere('make_model', 'like', "%{$term}%")))
            ->when(request('status'), fn ($q, $status) => $q->where('status', $status))
            ->orderBy('vehicle_no')
            ->paginate(25)
            ->withQueryString();

        return view('admin.vehicles.index', compact('vehicles'));
    }

    public function create(): View
    {
        return view('admin.vehicles.form', [
            'vehicle' => null,
            'campuses' => Campus::where('status', 'active')->orderBy('name_en')->get(),
        ]);
    }

    public function store(VehicleRequest $request): RedirectResponse
    {
        $vehicle = Vehicle::create($request->validated() + [
            'institution_id' => Institution::currentId(),
        ]);

        Audit::record('vehicle.create', $vehicle, null, $vehicle->only(['vehicle_no', 'type', 'status']), null);

        return redirect()->route('admin.vehicles.index')->with('status', 'Vehicle created.');
    }

    public function edit(Vehicle $vehicle): View
    {
        return view('admin.vehicles.form', [
            'vehicle' => $vehicle,
            'campuses' => Campus::where('status', 'active')->orderBy('name_en')->get(),
        ]);
    }

    public function update(VehicleRequest $request, Vehicle $vehicle): RedirectResponse
    {
        $old = $vehicle->only(['vehicle_no', 'type', 'capacity', 'status']);
        $vehicle->update($request->validated());

        Audit::record('vehicle.update', $vehicle, $old, $vehicle->only(array_keys($old)), null);

        return redirect()->route('admin.vehicles.index')->with('status', 'Vehicle updated.');
    }

    public function destroy(Vehicle $vehicle): RedirectResponse
    {
        abort_if(
            \App\Models\StudentTransportAllocation::where('vehicle_id', $vehicle->id)->where('status', 'active')->exists(),
            422, 'Cannot delete a vehicle with active student allocations.'
        );

        $vehicle->delete();

        Audit::record('vehicle.delete', $vehicle, $vehicle->only(['vehicle_no']), null, null);

        return redirect()->route('admin.vehicles.index')->with('status', 'Vehicle deleted.');
    }
}
