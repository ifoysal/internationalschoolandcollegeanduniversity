<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CampusRequest;
use App\Models\Campus;
use App\Services\CampusScopeService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CampusController extends Controller
{
    public function __construct(private CampusScopeService $scope) {}

    public function index(): View
    {
        $user = request()->user();

        $this->authorize('viewAny', Campus::class);

        $campuses = $this->scope
            ->applyTo(Campus::query(), $user, $user->institution_id)
            ->with('buildings.rooms')
            ->orderBy('code')
            ->paginate(15);

        return view('admin.campuses.index', compact('campuses'));
    }

    public function create(): View
    {
        $this->authorize('create', Campus::class);

        return view('admin.campuses.form', [
            'campus' => null,
            'media' => \App\Models\CmsMedia::where('kind', 'image')->latest()->limit(50)->get(),
        ]);
    }

    public function store(CampusRequest $request): RedirectResponse
    {
        $user = $request->user();
        $this->authorize('create', Campus::class);
        abort_if($user->institution_id === null, 403);

        $campus = Campus::create($request->validated() + [
            'institution_id' => $user->institution_id,
        ]);

        Audit::record('campus.create', $campus, null, $campus->only([
            'code', 'name_en', 'type', 'status',
        ]), $campus->id);

        return redirect()->route('admin.campuses.show', $campus)
            ->with('status', 'Campus created.');
    }

    public function show(Campus $campus): View
    {
        $this->authorize('view', $campus);

        $campus->load('buildings.rooms');

        return view('admin.campuses.show', compact('campus'));
    }

    public function edit(Campus $campus): View
    {
        $this->authorize('update', $campus);

        return view('admin.campuses.form', [
            'campus' => $campus,
            'media' => \App\Models\CmsMedia::where('kind', 'image')->latest()->limit(50)->get(),
        ]);
    }

    public function update(CampusRequest $request, Campus $campus): RedirectResponse
    {
        $this->authorize('update', $campus);

        $old = $campus->only(['code', 'name_en', 'name_bn', 'type', 'address', 'phone', 'cover_image_id', 'status']);
        $campus->update($request->validated());

        Audit::record('campus.update', $campus, $old, $campus->only(array_keys($old)), $campus->id);

        return redirect()->route('admin.campuses.show', $campus)
            ->with('status', 'Campus updated.');
    }
}
