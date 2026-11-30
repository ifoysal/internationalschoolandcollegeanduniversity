<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SchoolClassRequest;
use App\Models\Campus;
use App\Models\EducationLevel;
use App\Models\Program;
use App\Models\SchoolClass;
use App\Services\CampusScopeService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SchoolClassController extends Controller
{
    public function __construct(private CampusScopeService $scope) {}

    public function index(): View
    {
        $campusIds = $this->scopedCampuses(request()->user())->pluck('id');

        $classes = SchoolClass::whereIn('campus_id', $campusIds)
            ->with(['campus', 'program.department', 'educationLevel', 'sections'])
            ->orderBy('sequence')
            ->paginate(20);

        return view('admin.classes.index', compact('classes'));
    }

    public function create(): View
    {
        return view('admin.classes.form', $this->formData(null));
    }

    public function store(SchoolClassRequest $request): RedirectResponse
    {
        $this->assertCampusAllowed($request->input('campus_id'));
        $this->assertProgramInCampus($request->input('program_id'), $request->input('campus_id'));

        $class = SchoolClass::create($request->validated());

        Audit::record('class.create', $class, null, $class->only(['campus_id', 'program_id', 'name_en', 'sequence']), $class->campus_id);

        return redirect()->route('admin.classes.index')->with('status', 'Class created.');
    }

    public function edit(SchoolClass $class): View
    {
        $this->assertCampusAllowed($class->campus_id);

        return view('admin.classes.form', $this->formData($class));
    }

    public function update(SchoolClassRequest $request, SchoolClass $class): RedirectResponse
    {
        $this->assertCampusAllowed($class->campus_id);
        $this->assertCampusAllowed($request->input('campus_id'));
        $this->assertProgramInCampus($request->input('program_id'), $request->input('campus_id'));

        $class->update($request->validated());

        Audit::record('class.update', $class, null, $class->only(['campus_id', 'program_id', 'name_en', 'sequence']), $class->campus_id);

        return redirect()->route('admin.classes.index')->with('status', 'Class updated.');
    }

    private function formData(?SchoolClass $class): array
    {
        $user = request()->user();
        $campusIds = $this->scopedCampuses($user)->pluck('id');

        return [
            'class' => $class,
            'campuses' => $this->scopedCampuses($user)->orderBy('code')->get(['id', 'code', 'name_en']),
            'programs' => Program::whereIn('campus_id', $campusIds)->with('department')->orderBy('code')->get(['id', 'campus_id', 'department_id', 'code', 'name_en']),
            'levels' => EducationLevel::orderBy('code')->get(['id', 'code', 'name_en']),
        ];
    }

    private function scopedCampuses($user)
    {
        return $this->scope->applyTo(Campus::query(), $user, $user->institution_id);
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

    private function assertProgramInCampus(string $programId, string $campusId): void
    {
        abort_unless(Program::whereKey($programId)->where('campus_id', $campusId)->exists(), 422);
    }
}
