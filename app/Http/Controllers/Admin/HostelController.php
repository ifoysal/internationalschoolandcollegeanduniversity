<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campus;
use App\Models\Hostel;
use App\Models\HostelBed;
use App\Models\HostelBuilding;
use App\Models\HostelRoom;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HostelController extends Controller
{
    public function index(): View
    {
        return view('admin.hostels.index', [
            'hostels' => Hostel::with(['campus:id,name_en', 'buildings.rooms.beds'])
                ->when(request('status'), fn ($q, $v) => $q->where('status', $v))
                ->orderBy('code')->paginate(25)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return view('admin.hostels.form', [
            'hostel' => new Hostel,
            'campuses' => Campus::orderBy('code')->get(['id', 'code', 'name_en']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['status'] = 'active';
        $hostel = Hostel::create($data + [
            'institution_id' => $request->user()->institution_id,
        ]);

        Audit::record('hostel.create', $hostel, null, $hostel->only(['code', 'name_en', 'campus_id']), null);

        return redirect()->route('admin.hostels.show', $hostel)->with('status', 'Hostel created.');
    }

    public function show(Hostel $hostel): View
    {
        $hostel->load(['campus:id,name_en', 'buildings.rooms.beds.activeAllocation.student.user.profile']);

        $totalBeds = $hostel->buildings->flatMap->rooms->flatMap->beds->count();
        $occupiedBeds = $hostel->buildings->flatMap->rooms->flatMap->beds
            ->filter(fn ($b) => $b->activeAllocation)->count();

        return view('admin.hostels.show', [
            'hostel' => $hostel,
            'totalBeds' => $totalBeds,
            'occupiedBeds' => $occupiedBeds,
        ]);
    }

    public function edit(Hostel $hostel): View
    {
        return view('admin.hostels.form', [
            'hostel' => $hostel,
            'campuses' => Campus::orderBy('code')->get(['id', 'code', 'name_en']),
        ]);
    }

    public function update(Request $request, Hostel $hostel): RedirectResponse
    {
        $old = $hostel->only(['code', 'name_en', 'type', 'campus_id', 'status']);
        $hostel->update($this->validated($request));

        Audit::record('hostel.update', $hostel, $old, $hostel->only(array_keys($old)), null);

        return redirect()->route('admin.hostels.show', $hostel)->with('status', 'Hostel updated.');
    }

    public function destroy(Hostel $hostel): RedirectResponse
    {
        abort_if(
            $hostel->buildings->flatMap->rooms->flatMap->beds->contains(fn ($b) => $b->activeAllocation),
            422, 'Hostel has occupied beds.'
        );
        $hostel->delete();

        Audit::record('hostel.delete', $hostel, $hostel->only(['code', 'name_en']), null, null);

        return redirect()->route('admin.hostels.index')->with('status', 'Hostel deleted.');
    }

    public function storeBuilding(Request $request, Hostel $hostel): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:30'],
            'name_en' => ['required', 'string', 'max:120'],
            'name_bn' => ['nullable', 'string', 'max:120'],
            'floors' => ['nullable', 'integer', 'min:1'],
        ]);

        $building = $hostel->buildings()->create($data + ['status' => 'active']);
        Audit::record('hostel_building.create', $building, null, null, null);

        return redirect()->route('admin.hostels.show', $hostel)->with('status', 'Building added.');
    }

    public function storeRoom(Request $request, Hostel $hostel): RedirectResponse
    {
        $data = $request->validate([
            'hostel_building_id' => ['required', 'string', 'exists:hostel_buildings,id'],
            'room_no' => ['required', 'string', 'max:30'],
            'type' => ['required', Rule::in(['single', 'shared', 'dormitory'])],
            'capacity' => ['required', 'integer', 'min:1', 'max:20'],
            'monthly_fee' => ['nullable', 'numeric', 'min:0'],
        ]);
        $this->assertBuildingInHostel($data['hostel_building_id'], $hostel);

        $room = HostelRoom::create([
            'hostel_building_id' => $data['hostel_building_id'],
            'room_no' => $data['room_no'],
            'type' => $data['type'],
            'capacity' => $data['capacity'],
            'monthly_fee_poisha' => isset($data['monthly_fee']) ? \App\Support\Money::toPoisha($data['monthly_fee']) : null,
            'status' => 'active',
        ]);
        Audit::record('hostel_room.create', $room, null, null, null);

        return redirect()->route('admin.hostels.show', $hostel)->with('status', 'Room added.');
    }

    public function storeBed(Request $request, Hostel $hostel): RedirectResponse
    {
        $data = $request->validate([
            'hostel_room_id' => ['required', 'string', 'exists:hostel_rooms,id'],
            'bed_no' => ['required', 'string', 'max:20'],
            'monthly_fee' => ['nullable', 'numeric', 'min:0'],
        ]);
        $room = HostelRoom::with('building')->findOrFail($data['hostel_room_id']);
        abort_unless($room->building?->hostel_id === $hostel->id, 422, 'Room does not belong to this hostel.');

        $bed = HostelBed::create([
            'hostel_room_id' => $room->id,
            'bed_no' => $data['bed_no'],
            'monthly_fee_poisha' => isset($data['monthly_fee']) ? \App\Support\Money::toPoisha($data['monthly_fee']) : null,
            'status' => 'available',
        ]);
        Audit::record('hostel_bed.create', $bed, null, null, null);

        return redirect()->route('admin.hostels.show', $hostel)->with('status', 'Bed added.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'campus_id' => ['nullable', 'string', 'exists:campuses,id'],
            'code' => ['required', 'string', 'max:30'],
            'name_en' => ['required', 'string', 'max:160'],
            'name_bn' => ['nullable', 'string', 'max:160'],
            'type' => ['required', Rule::in(['boys', 'girls', 'mixed', 'staff'])],
            'warden_name' => ['nullable', 'string', 'max:120'],
            'warden_phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);
    }

    private function assertBuildingInHostel(string $buildingId, Hostel $hostel): void
    {
        abort_unless(HostelBuilding::whereKey($buildingId)->where('hostel_id', $hostel->id)->exists(), 422);
    }
}
