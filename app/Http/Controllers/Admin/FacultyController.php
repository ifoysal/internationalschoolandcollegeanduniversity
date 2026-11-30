<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FacultyRequest;
use App\Models\Campus;
use App\Models\Faculty;
use App\Services\CampusScopeService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class FacultyController extends Controller
{
    public function __construct(private CampusScopeService $scope) {}

    public function index(): View
    {
        $user = request()->user();
        $campusIds = $this->scopedCampuses($user)->pluck('id');

        $faculties = Faculty::whereIn('campus_id', $campusIds)
            ->with(['campus', 'departments'])
            ->orderBy('code')
            ->paginate(20);

        return view('admin.faculties.index', compact('faculties'));
    }

    public function create(): View
    {
        return view('admin.faculties.form', [
            'faculty' => null,
            'campuses' => $this->campusOptions(),
        ]);
    }

    public function store(FacultyRequest $request): RedirectResponse
    {
        $this->assertCampusAllowed($request->input('campus_id'));

        $faculty = Faculty::create($request->validated());

        Audit::record('faculty.create', $faculty, null, $faculty->only(['campus_id', 'code', 'name_en']), $faculty->campus_id);

        return redirect()->route('admin.faculties.index')->with('status', 'Faculty created.');
    }

    public function edit(Faculty $faculty): View
    {
        $this->assertCampusAllowed($faculty->campus_id);

        return view('admin.faculties.form', [
            'faculty' => $faculty,
            'campuses' => $this->campusOptions(),
        ]);
    }

    public function update(FacultyRequest $request, Faculty $faculty): RedirectResponse
    {
        $this->assertCampusAllowed($faculty->campus_id);
        $this->assertCampusAllowed($request->input('campus_id'));

        $faculty->update($request->validated());

        Audit::record('faculty.update', $faculty, null, $faculty->only(['campus_id', 'code', 'name_en', 'name_bn']), $faculty->campus_id);

        return redirect()->route('admin.faculties.index')->with('status', 'Faculty updated.');
    }

    private function scopedCampuses($user)
    {
        return $this->scope->applyTo(Campus::query(), $user, $user->institution_id);
    }

    private function campusOptions()
    {
        return $this->scopedCampuses(request()->user())->orderBy('code')->get(['id', 'code', 'name_en']);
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
}
