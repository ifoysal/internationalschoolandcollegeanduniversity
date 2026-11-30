<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HostelAllocation;
use App\Models\HostelBed;
use App\Models\Student;
use App\Support\Audit;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HostelAllocationController extends Controller
{
    public function index(): View
    {
        $allocations = HostelAllocation::with([
            'student.user.profile',
            'bed.room.building.hostel.campus',
        ])
            ->when(request('status'), fn ($q, $v) => $q->where('status', $v))
            ->when(request('hostel'), fn ($q, $v) => $q->whereHas('bed.room.building', fn ($b) => $b->where('hostel_id', $v)))
            ->latest('allocated_on')->paginate(25)->withQueryString();

        return view('admin.hostel-allocations.index', [
            'allocations' => $allocations,
            'hostels' => \App\Models\Hostel::orderBy('code')->get(['id', 'code', 'name_en']),
            'students' => Student::with('user.profile')->orderBy('student_no')->limit(500)->get(),
            'beds' => HostelBed::where('status', 'available')
                ->whereDoesntHave('activeAllocation')
                ->with('room.building.hostel')
                ->get()
                ->mapWithKeys(fn ($b) => [$b->id => $b->room->building->hostel->name_en.' / '.$b->room->building->name_en.' / '.$b->room->room_no.' / Bed '.$b->bed_no]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $bed = HostelBed::with('room.building.hostel')->findOrFail($data['hostel_bed_id']);

        abort_unless($bed->status === 'available' && ! $bed->activeAllocation, 422, 'Bed is not available.');
        abort_if(
            HostelAllocation::where('student_id', $data['student_id'])->where('status', 'active')->exists(),
            422, 'Student already has an active hostel allocation.'
        );

        $allocation = HostelAllocation::create([
            'institution_id' => $request->user()->institution_id,
            'student_id' => $data['student_id'],
            'hostel_bed_id' => $bed->id,
            'allocated_on' => $data['allocated_on'],
            'monthly_fee_poisha' => $bed->monthly_fee_poisha ?? ($data['monthly_fee'] ?? null ? Money::toPoisha($data['monthly_fee']) : null),
            'status' => 'active',
            'notes' => $data['notes'] ?? null,
        ]);
        $bed->update(['status' => 'occupied']);

        Audit::record('hostel_allocation.create', $allocation, null, $allocation->only(['student_id', 'hostel_bed_id']), $bed->room->building->hostel?->campus_id);

        return redirect()->route('admin.hostel-allocations.index')->with('status', 'Bed allocated.');
    }

    public function update(Request $request, HostelAllocation $allocation): RedirectResponse
    {
        abort_unless($allocation->status === 'active', 422, 'Allocation already ended.');
        $data = $request->validate([
            'ends_on' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $allocation->update($data);
        Audit::record('hostel_allocation.update', $allocation, null, $allocation->only(['ends_on', 'notes']), null);

        return redirect()->route('admin.hostel-allocations.index')->with('status', 'Allocation updated.');
    }

    public function destroy(HostelAllocation $allocation): RedirectResponse
    {
        abort_unless($allocation->status === 'active', 422, 'Allocation already ended.');

        $bed = $allocation->bed;
        $allocation->update(['status' => 'vacated', 'ends_on' => now()->toDateString()]);
        $bed?->update(['status' => 'available']);

        Audit::record('hostel_allocation.vacate', $allocation, ['status' => 'active'], ['status' => 'vacated'], null);

        return redirect()->route('admin.hostel-allocations.index')->with('status', 'Bed vacated.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'student_id' => ['required', 'string', 'exists:students,id'],
            'hostel_bed_id' => ['required', 'string', 'exists:hostel_beds,id'],
            'allocated_on' => ['required', 'date'],
            'monthly_fee' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
    }
}
