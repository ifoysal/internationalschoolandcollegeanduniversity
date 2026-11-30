<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BuildingRequest;
use App\Models\Campus;
use App\Services\CampusScopeService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;

class BuildingController extends Controller
{
    public function __construct(private CampusScopeService $scope) {}

    public function store(BuildingRequest $request, Campus $campus): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user->hasPermission('building.manage') && $this->scope->canAccess($user, $campus->id),
            403
        );

        $building = $campus->buildings()->create($request->validated());

        Audit::record('building.create', $building, null, $building->only(['name', 'code']), $campus->id);

        return back()->with('status', 'Building added.');
    }
}
