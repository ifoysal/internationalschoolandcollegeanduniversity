<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RoomRequest;
use App\Models\Campus;
use App\Services\CampusScopeService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;

class RoomController extends Controller
{
    public function __construct(private CampusScopeService $scope) {}

    public function store(RoomRequest $request, Campus $campus): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user->hasPermission('building.manage') && $this->scope->canAccess($user, $campus->id),
            403
        );

        $room = $campus->buildings()
            ->whereKey($request->validated('building_id'))
            ->firstOrFail()
            ->rooms()
            ->create(collect($request->validated())->except('building_id')->all());

        Audit::record('room.create', $room, null, $room->only(['room_no', 'type', 'capacity']), $campus->id);

        return back()->with('status', 'Room added.');
    }
}
