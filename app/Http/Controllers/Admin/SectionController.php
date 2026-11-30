<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SectionRequest;
use App\Models\AcademicYear;
use App\Models\Campus;
use App\Models\Room;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Shift;
use App\Services\CampusScopeService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SectionController extends Controller
{
    public function __construct(private CampusScopeService $scope) {}

    public function index(): View
    {
        $campusIds = $this->scopedCampuses(request()->user())->pluck('id');

        $sections = Section::whereHas('class', fn ($q) => $q->whereIn('campus_id', $campusIds))
            ->with(['class.program', 'academicYear', 'shift', 'room.building'])
            ->orderBy('name')
            ->paginate(25);

        return view('admin.sections.index', compact('sections'));
    }

    public function create(): View
    {
        return view('admin.sections.form', $this->formData(null));
    }

    public function store(SectionRequest $request): RedirectResponse
    {
        $class = SchoolClass::findOrFail($request->input('class_id'));
        $this->assertCampusAllowed($class->campus_id);
        $this->assertShiftInScope($request->input('shift_id'));
        $this->assertRoomInScope($request->input('room_id'));

        $section = Section::create($request->validated());

        Audit::record('section.create', $section, null, $section->only(['class_id', 'academic_year_id', 'name', 'capacity', 'status']), $class->campus_id);

        return redirect()->route('admin.sections.index')->with('status', 'Section created.');
    }

    public function edit(Section $section): View
    {
        $this->assertCampusAllowed($section->class->campus_id);

        return view('admin.sections.form', $this->formData($section));
    }

    public function update(SectionRequest $request, Section $section): RedirectResponse
    {
        $campusId = $section->class->campus_id;
        $this->assertCampusAllowed($campusId);

        $newClass = SchoolClass::findOrFail($request->input('class_id'));
        $this->assertCampusAllowed($newClass->campus_id);
        $this->assertShiftInScope($request->input('shift_id'));
        $this->assertRoomInScope($request->input('room_id'));

        $section->update($request->validated());

        Audit::record('section.update', $section, null, $section->only(['class_id', 'academic_year_id', 'name', 'capacity', 'status']), $newClass->campus_id);

        return redirect()->route('admin.sections.index')->with('status', 'Section updated.');
    }

    private function formData(?Section $section): array
    {
        $user = request()->user();
        $campusIds = $this->scopedCampuses($user)->pluck('id');

        return [
            'section' => $section,
            'classes' => SchoolClass::whereIn('campus_id', $campusIds)->with('program')->orderBy('name_en')->get(['id', 'campus_id', 'program_id', 'name_en']),
            'years' => AcademicYear::where('institution_id', $user->institution_id)->orderByDesc('starts_on')->get(['id', 'name', 'starts_on']),
            'shifts' => Shift::whereIn('campus_id', $campusIds)->orderBy('name')->get(['id', 'campus_id', 'name']),
            'rooms' => Room::whereHas('building', fn ($q) => $q->whereIn('campus_id', $campusIds))->with('building')->orderBy('room_no')->get(['id', 'room_no', 'capacity']),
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

    private function assertShiftInScope(?string $shiftId): void
    {
        if ($shiftId === null || $shiftId === '') {
            return;
        }
        $campusIds = $this->scopedCampuses(request()->user())->pluck('id');
        abort_unless(Shift::whereKey($shiftId)->whereIn('campus_id', $campusIds)->exists(), 422);
    }

    private function assertRoomInScope(?string $roomId): void
    {
        if ($roomId === null || $roomId === '') {
            return;
        }
        $campusIds = $this->scopedCampuses(request()->user())->pluck('id');
        abort_unless(Room::whereKey($roomId)->whereHas('building', fn ($q) => $q->whereIn('campus_id', $campusIds))->exists(), 422);
    }
}
