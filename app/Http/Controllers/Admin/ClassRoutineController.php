<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ClassRoutineRequest;
use App\Http\Requests\Admin\RoutinePeriodRequest;
use App\Models\AcademicYear;
use App\Models\Campus;
use App\Models\ClassRoutine;
use App\Models\Employee;
use App\Models\Room;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use App\Services\CampusScopeService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ClassRoutineController extends Controller
{
    public const WEEKDAYS = [1 => 'Saturday', 2 => 'Sunday', 3 => 'Monday', 4 => 'Tuesday', 5 => 'Wednesday', 6 => 'Thursday', 7 => 'Friday'];

    public function __construct(private CampusScopeService $scope) {}

    public function index(): View
    {
        $user = request()->user();
        $campusIds = $this->scopedCampuses($user)->pluck('id');

        $routines = ClassRoutine::whereIn('campus_id', $campusIds)
            ->with(['campus', 'academicYear', 'section.class', 'periods'])
            ->when(request('academic_year_id'), fn ($q, $v) => $q->where('academic_year_id', $v))
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.routines.index', [
            'routines' => $routines,
            'academicYears' => AcademicYear::where('institution_id', $user->institution_id)->orderByDesc('starts_on')->get(['id', 'name']),
        ]);
    }

    public function create(): View
    {
        $campusIds = $this->scopedCampuses(request()->user())->pluck('id');

        return view('admin.routines.form', [
            'routine' => null,
            'campuses' => $this->campusOptions(),
            'academicYears' => $this->academicYearOptions(),
            'sections' => $this->sectionOptions($campusIds),
        ]);
    }

    public function store(ClassRoutineRequest $request): RedirectResponse
    {
        $this->assertCampusAllowed($request->input('campus_id'));

        $routine = ClassRoutine::create($request->validated());

        Audit::record('class_routine.create', $routine, null, $routine->only(['campus_id', 'academic_year_id', 'section_id', 'name']), $routine->campus_id);

        return redirect()->route('admin.routines.show', $routine)->with('status', 'Class routine created.');
    }

    public function show(ClassRoutine $classRoutine): View
    {
        $this->assertCampusAllowed($classRoutine->campus_id);

        $classRoutine->load(['campus', 'academicYear', 'section.class', 'periods.subject', 'periods.employee.user.profile', 'periods.room']);

        $campusIds = $this->scopedCampuses(request()->user())->pluck('id');
        $grid = $classRoutine->periods->groupBy('weekday')->map->groupBy('period_no');

        return view('admin.routines.show', [
            'routine' => $classRoutine,
            'grid' => $grid,
            'weekdays' => self::WEEKDAYS,
            'maxPeriod' => max(8, $classRoutine->periods->max('period_no') ?? 0),
            'subjects' => Subject::orderBy('code')->get(['id', 'code', 'name_en']),
            'employees' => Employee::where('campus_id', $classRoutine->campus_id)->where('status', 'active')
                ->with('user.profile')->orderBy('employee_no')->get(['id', 'employee_no', 'user_id']),
            'rooms' => Room::whereHas('building', fn ($q) => $q->where('campus_id', $classRoutine->campus_id))
                ->orderBy('room_no')->get(['id', 'room_no']),
        ]);
    }

    public function edit(ClassRoutine $classRoutine): View
    {
        $this->assertCampusAllowed($classRoutine->campus_id);
        $campusIds = $this->scopedCampuses(request()->user())->pluck('id');

        return view('admin.routines.form', [
            'routine' => $classRoutine,
            'campuses' => $this->campusOptions(),
            'academicYears' => $this->academicYearOptions(),
            'sections' => $this->sectionOptions($campusIds),
        ]);
    }

    public function update(ClassRoutineRequest $request, ClassRoutine $classRoutine): RedirectResponse
    {
        $this->assertCampusAllowed($classRoutine->campus_id);
        $this->assertCampusAllowed($request->input('campus_id'));

        $classRoutine->update($request->validated());

        Audit::record('class_routine.update', $classRoutine, null, $classRoutine->only(['campus_id', 'academic_year_id', 'section_id', 'name']), $classRoutine->campus_id);

        return redirect()->route('admin.routines.show', $classRoutine)->with('status', 'Routine updated.');
    }

    public function storePeriod(RoutinePeriodRequest $request, ClassRoutine $classRoutine): RedirectResponse
    {
        $this->assertCampusAllowed($classRoutine->campus_id);

        $period = $classRoutine->periods()->create($request->validated());

        Audit::record('routine_period.create', $period, null, $period->only(['routine_id', 'weekday', 'period_no', 'subject_id']), $classRoutine->campus_id);

        return redirect()->route('admin.routines.show', $classRoutine)->with('status', 'Period added.');
    }

    public function destroyPeriod(ClassRoutine $classRoutine, \App\Models\RoutinePeriod $routinePeriod): RedirectResponse
    {
        $this->assertCampusAllowed($classRoutine->campus_id);
        abort_unless($routinePeriod->routine_id === $classRoutine->id, 404);

        Audit::record('routine_period.delete', $routinePeriod, $routinePeriod->only(['routine_id', 'weekday', 'period_no']), null, $classRoutine->campus_id);
        $routinePeriod->delete();

        return redirect()->route('admin.routines.show', $classRoutine)->with('status', 'Period removed.');
    }

    private function scopedCampuses($user)
    {
        return $this->scope->applyTo(Campus::query(), $user, $user->institution_id);
    }

    private function campusOptions()
    {
        return $this->scopedCampuses(request()->user())->orderBy('code')->get(['id', 'code', 'name_en']);
    }

    private function academicYearOptions()
    {
        return AcademicYear::where('institution_id', request()->user()->institution_id)
            ->orderByDesc('starts_on')->get(['id', 'name']);
    }

    private function sectionOptions($campusIds)
    {
        return Section::whereIn('class_id', SchoolClass::whereIn('campus_id', $campusIds)->select('id'))
            ->with('class:id,campus_id,name_en')
            ->orderBy('name')->get(['id', 'class_id', 'academic_year_id', 'name']);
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
