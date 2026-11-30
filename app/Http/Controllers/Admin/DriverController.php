<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DriverRequest;
use App\Models\Driver;
use App\Models\Institution;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DriverController extends Controller
{
    public function index(): View
    {
        $drivers = Driver::with('user.profile')
            ->when(request('q'), fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$term}%")
                ->orWhere('name_bn', 'like', "%{$term}%")
                ->orWhere('phone', 'like', "%{$term}%")
                ->orWhere('license_no', 'like', "%{$term}%")))
            ->when(request('status'), fn ($q, $status) => $q->where('status', $status))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('admin.drivers.index', compact('drivers'));
    }

    public function create(): View
    {
        return view('admin.drivers.form', $this->formData(null));
    }

    public function store(DriverRequest $request): RedirectResponse
    {
        $driver = Driver::create($request->validated() + [
            'institution_id' => Institution::currentId(),
        ]);

        Audit::record('driver.create', $driver, null, $driver->only(['name', 'phone', 'status']), null);

        return redirect()->route('admin.drivers.index')->with('status', 'Driver created.');
    }

    public function edit(Driver $driver): View
    {
        return view('admin.drivers.form', $this->formData($driver));
    }

    public function update(DriverRequest $request, Driver $driver): RedirectResponse
    {
        $old = $driver->only(['name', 'name_bn', 'phone', 'license_no', 'status']);
        $driver->update($request->validated());

        Audit::record('driver.update', $driver, $old, $driver->only(array_keys($old)), null);

        return redirect()->route('admin.drivers.index')->with('status', 'Driver updated.');
    }

    public function destroy(Driver $driver): RedirectResponse
    {
        $driver->delete();

        Audit::record('driver.delete', $driver, $driver->only(['name']), null, null);

        return redirect()->route('admin.drivers.index')->with('status', 'Driver deleted.');
    }

    private function formData(?Driver $driver): array
    {
        return [
            'driver' => $driver,
            'users' => User::with('profile')->orderBy('email')->limit(500)->get(),
        ];
    }
}
