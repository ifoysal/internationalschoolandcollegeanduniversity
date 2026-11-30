<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TeacherAssignmentRequest;
use App\Models\AcademicYear;
use App\Models\Campus;
use App\Models\Employee;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use App\Models\TeacherAssignment;
use App\Services\CampusScopeService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TeacherAssignmentController extends Controller
{
    public function __construct(private CampusScopeService $scope) {}

    public function index(): View
    {
        $user = request()->user();
        $campusIds = $this->scopedCampuses($user)->pluck('id');

        $assignments = TeacherAssignment::whereIn('campus_id', $campusIds)
            ->with(['employee.user.profile', 'campus', 'academicYear', 'class', 'section', 'subject'])
            ->when(request('academic_year_id'), fn ($q, $v) => $q->where('academic_year_id', $v))
            ->orderByDesc('created_at')
            ->paginate(25)
            ->withQueryString();

        return view('admin.teacher-assignments.index', [
            'assignments' => $assignments,
            'academicYears' => AcademicYear::where('institution_id', $user->institution_id)->orderByDesc('starts_on')->get(['id', 'name']),
        ]);
    }

    public function create(): View
    {
        $scope = $this->scopedCampuses(request()->user())->pluck('id');

        return view('admin.teacher-assignments.form', [
            'assignment' => null,
            'campuses' => $this->campusOptions(),
            'academicYears' => $this->academicYearOptions(),
            'employees' => $this->employeeOptions(null, $scope),
            'classes' => SchoolClass::whereIn('campus_id', $scope)->orderBy('sequence')->get(['id', 'campus_id', 'name_en']),
            'sections' => Section::whereIn('class_id', SchoolClass::whereIn('campus_id', $scope)->select('id'))
                ->get(['id', 'class_id', 'academic_year_id', 'name']),
            'subjects' => Subject::orderBy('code')->get(['id', 'code', 'name_en']),
        ]);
    }

    public function store(TeacherAssignmentRequest $request): RedirectResponse
    {
        $this->assertCampusAllowed($request->input('campus_id'));

        $assignment = TeacherAssignment::create($request->validated());

        Audit::record('teacher_assignment.create', $assignment, null, $assignment->only(['campus_id', 'employee_id', 'class_id', 'subject_id', 'status']), $assignment->campus_id);

        return redirect()->route('admin.teacher-assignments.index')->with('status', 'Teacher assignment created.');
    }

    public function edit(TeacherAssignment $teacherAssignment): View
    {
        $this->assertCampusAllowed($teacherAssignment->campus_id);

        $scope = $this->scopedCampuses(request()->user())->pluck('id');

        return view('admin.teacher-assignments.form', [
            'assignment' => $teacherAssignment,
            'campuses' => $this->campusOptions(),
            'academicYears' => $this->academicYearOptions(),
            'employees' => $this->employeeOptions($teacherAssignment->employee_id, $scope),
            'classes' => SchoolClass::whereIn('campus_id', $scope)->orderBy('sequence')->get(['id', 'campus_id', 'name_en']),
            'sections' => Section::whereIn('class_id', SchoolClass::whereIn('campus_id', $scope)->select('id'))
                ->get(['id', 'class_id', 'academic_year_id', 'name']),
            'subjects' => Subject::orderBy('code')->get(['id', 'code', 'name_en']),
        ]);
    }

    public function update(TeacherAssignmentRequest $request, TeacherAssignment $teacherAssignment): RedirectResponse
    {
        $this->assertCampusAllowed($teacherAssignment->campus_id);
        $this->assertCampusAllowed($request->input('campus_id'));

        $teacherAssignment->update($request->validated());

        Audit::record('teacher_assignment.update', $teacherAssignment, null, $teacherAssignment->only(['campus_id', 'employee_id', 'class_id', 'subject_id', 'status']), $teacherAssignment->campus_id);

        return redirect()->route('admin.teacher-assignments.index')->with('status', 'Teacher assignment updated.');
    }

    public function destroy(TeacherAssignment $teacherAssignment): RedirectResponse
    {
        $this->assertCampusAllowed($teacherAssignment->campus_id);

        Audit::record('teacher_assignment.delete', $teacherAssignment, $teacherAssignment->only(['campus_id', 'employee_id', 'class_id', 'subject_id']), null, $teacherAssignment->campus_id);
        $teacherAssignment->delete();

        return redirect()->route('admin.teacher-assignments.index')->with('status', 'Teacher assignment removed.');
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

    private function employeeOptions(?string $currentId, $campusIds)
    {
        return Employee::whereIn('campus_id', $campusIds)
            ->where('status', 'active')
            ->when($currentId, fn ($q) => $q->orWhere('id', $currentId))
            ->with('user.profile')
            ->orderBy('employee_no')
            ->get(['id', 'campus_id', 'employee_no', 'user_id']);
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
