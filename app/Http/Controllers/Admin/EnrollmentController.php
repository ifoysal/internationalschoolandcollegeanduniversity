<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\EnrollmentRequest;
use App\Models\AcademicYear;
use App\Models\Campus;
use App\Models\Program;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\StudentStatusHistory;
use App\Services\CampusScopeService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class EnrollmentController extends Controller
{
    public function __construct(private CampusScopeService $scope) {}

    public function index(): View
    {
        $campusIds = $this->scopedCampuses(request()->user())->pluck('id');

        $enrollments = StudentEnrollment::whereIn('campus_id', $campusIds)
            ->with(['student.profile', 'program', 'class', 'section', 'academicYear', 'campus'])
            ->when(request('year'), fn ($q, $y) => $q->where('academic_year_id', $y))
            ->when(request('status'), fn ($q, $s) => $q->where('status', $s))
            ->orderByDesc('started_on')
            ->paginate(25)
            ->withQueryString();

        return view('admin.enrollments.index', [
            'enrollments' => $enrollments,
            'years' => AcademicYear::where('institution_id', request()->user()->institution_id)->orderByDesc('starts_on')->get(['id', 'name']),
        ]);
    }

    public function create(): View
    {
        return view('admin.enrollments.form', $this->formData(null));
    }

    public function store(EnrollmentRequest $request): RedirectResponse
    {
        $this->assertCampusAllowed($request->input('campus_id'));
        $this->assertProgramInCampus($request->input('program_id'), $request->input('campus_id'));
        $this->assertClassInCampus($request->input('class_id'), $request->input('campus_id'));
        $this->assertSectionMatches($request->input('section_id'), $request->input('class_id'), $request->input('academic_year_id'));
        $this->assertStudentInInstitution($request->input('student_id'));
        $this->assertNoDuplicateActive($request);

        $enrollment = DB::transaction(function () use ($request) {
            $enrollment = StudentEnrollment::create($request->validated());
            $enrollment->statusHistories()->create([
                'from_status' => null,
                'to_status' => $enrollment->status,
                'reason' => 'Enrollment created',
                'actor_id' => $request->user()->id,
                'changed_at' => now(),
            ]);

            return $enrollment;
        });

        Audit::record('enrollment.create', $enrollment, null, $enrollment->only(['student_id', 'campus_id', 'program_id', 'class_id', 'section_id', 'status']), $enrollment->campus_id);

        return redirect()->route('admin.enrollments.index')->with('status', 'Enrollment created.');
    }

    public function edit(StudentEnrollment $enrollment): View
    {
        $this->assertCampusAllowed($enrollment->campus_id);

        return view('admin.enrollments.form', $this->formData($enrollment));
    }

    public function update(EnrollmentRequest $request, StudentEnrollment $enrollment): RedirectResponse
    {
        $this->assertCampusAllowed($enrollment->campus_id);
        $this->assertCampusAllowed($request->input('campus_id'));
        $this->assertProgramInCampus($request->input('program_id'), $request->input('campus_id'));
        $this->assertClassInCampus($request->input('class_id'), $request->input('campus_id'));
        $this->assertSectionMatches($request->input('section_id'), $request->input('class_id'), $request->input('academic_year_id'));
        $this->assertNoDuplicateActive($request, $enrollment->id);

        DB::transaction(function () use ($request, $enrollment) {
            $oldStatus = $enrollment->status;
            $enrollment->update($request->validated());
            if ($enrollment->status !== $oldStatus) {
                $enrollment->statusHistories()->create([
                    'from_status' => $oldStatus,
                    'to_status' => $enrollment->status,
                    'actor_id' => $request->user()->id,
                    'changed_at' => now(),
                ]);
            }
        });

        Audit::record('enrollment.update', $enrollment, null, $enrollment->only(['student_id', 'campus_id', 'program_id', 'class_id', 'section_id', 'status']), $enrollment->campus_id);

        return redirect()->route('admin.enrollments.index')->with('status', 'Enrollment updated.');
    }

    public function syncSubjects(\Illuminate\Http\Request $request, StudentEnrollment $enrollment): RedirectResponse
    {
        $this->assertCampusAllowed($enrollment->campus_id);

        $versionId = $enrollment->curriculum_version_id ?? $enrollment->program?->curriculum_version_id;
        abort_unless($versionId, 422, 'No curriculum version linked to this enrollment.');

        $validIds = \App\Models\CurriculumSubject::where('curriculum_version_id', $versionId)
            ->pluck('subject_id')->all();

        $data = $request->validate([
            'subjects' => ['nullable', 'array'],
            'subjects.*' => ['string', \Illuminate\Validation\Rule::in($validIds)],
            'optional' => ['nullable', 'array'],
            'optional.*' => ['string', \Illuminate\Validation\Rule::in($validIds)],
        ]);

        $selected = $data['subjects'] ?? [];
        $optional = array_flip($data['optional'] ?? []);

        DB::transaction(function () use ($enrollment, $selected, $optional) {
            $enrollment->subjects()->whereNotIn('subject_id', $selected)->delete();
            foreach ($selected as $subjectId) {
                $enrollment->subjects()->updateOrCreate(
                    ['subject_id' => $subjectId],
                    ['is_optional' => isset($optional[$subjectId])],
                );
            }
        });

        Audit::record('enrollment.subjects_sync', $enrollment, null, ['count' => count($selected)], $enrollment->campus_id);

        return back()->with('status', 'Subjects updated.');
    }

    private function formData(?StudentEnrollment $enrollment): array
    {
        $user = request()->user();
        $campusIds = $this->scopedCampuses($user)->pluck('id');

        return [
            'enrollment' => $enrollment,
            'campuses' => $this->scopedCampuses($user)->orderBy('code')->get(['id', 'code', 'name_en']),
            'students' => Student::where('institution_id', $user->institution_id)->with('profile')->orderBy('student_no')->get(['id', 'student_no', 'status']),
            'years' => AcademicYear::where('institution_id', $user->institution_id)->orderByDesc('starts_on')->get(['id', 'name', 'starts_on']),
            'programs' => Program::whereIn('campus_id', $campusIds)->orderBy('code')->get(['id', 'campus_id', 'code', 'name_en']),
            'classes' => SchoolClass::whereIn('campus_id', $campusIds)->with('program')->orderBy('name_en')->get(['id', 'campus_id', 'program_id', 'name_en']),
            'sections' => Section::whereHas('class', fn ($q) => $q->whereIn('campus_id', $campusIds))->orderBy('name')->get(['id', 'class_id', 'academic_year_id', 'name']),
            'curriculumSubjects' => $enrollment ? $this->curriculumSubjectsFor($enrollment) : collect(),
            'assignedSubjectIds' => $enrollment ? $enrollment->subjects()->pluck('is_optional', 'subject_id')->all() : [],
        ];
    }

    private function curriculumSubjectsFor(StudentEnrollment $enrollment)
    {
        $versionId = $enrollment->curriculum_version_id ?? $enrollment->program?->curriculum_version_id;
        if (! $versionId) {
            return collect();
        }

        return \App\Models\CurriculumSubject::where('curriculum_version_id', $versionId)
            ->with('subject')
            ->get()
            ->sortBy(fn ($cs) => $cs->subject?->code)
            ->values();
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

    private function assertClassInCampus(string $classId, string $campusId): void
    {
        abort_unless(SchoolClass::whereKey($classId)->where('campus_id', $campusId)->exists(), 422);
    }

    private function assertSectionMatches(?string $sectionId, string $classId, string $yearId): void
    {
        if ($sectionId === null || $sectionId === '') {
            return;
        }
        abort_unless(
            Section::whereKey($sectionId)->where('class_id', $classId)->where('academic_year_id', $yearId)->exists(),
            422
        );
    }

    private function assertStudentInInstitution(string $studentId): void
    {
        abort_unless(
            Student::whereKey($studentId)->where('institution_id', request()->user()->institution_id)->exists(),
            422
        );
    }

    private function assertNoDuplicateActive(EnrollmentRequest $request, ?string $ignoreId = null): void
    {
        if ($request->input('status') !== 'active') {
            return;
        }
        $query = StudentEnrollment::where('student_id', $request->input('student_id'))
            ->where('academic_year_id', $request->input('academic_year_id'))
            ->where('program_id', $request->input('program_id'))
            ->where('status', 'active');
        if ($ignoreId) {
            $query->whereKeyNot($ignoreId);
        }
        abort_if($query->exists(), 422, 'Student already has an active enrollment for this program and year.');

        if ($request->filled('section_id') && $request->filled('roll_no')) {
            $rollQuery = StudentEnrollment::where('section_id', $request->input('section_id'))
                ->where('roll_no', $request->input('roll_no'))
                ->where('academic_year_id', $request->input('academic_year_id'));
            if ($ignoreId) {
                $rollQuery->whereKeyNot($ignoreId);
            }
            abort_if($rollQuery->exists(), 422, 'Roll number already taken in this section.');
        }
    }
}
