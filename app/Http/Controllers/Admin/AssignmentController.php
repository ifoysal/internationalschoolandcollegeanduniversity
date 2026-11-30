<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Campus;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StudentEnrollment;
use App\Models\Subject;
use App\Services\CampusScopeService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AssignmentController extends Controller
{
    public const STATUSES = ['draft', 'published', 'closed'];

    public const SUBMISSION_STATUSES = ['submitted', 'graded', 'returned'];

    public function __construct(private CampusScopeService $scope) {}

    public function index(): View
    {
        $campusIds = $this->scopedCampusIds(request()->user());

        $assignments = Assignment::whereIn('campus_id', $campusIds)
            ->with(['section.class', 'subject', 'employee.user.profile'])
            ->when(request('status'), fn ($q, $v) => $q->where('status', $v))
            ->orderByDesc('due_on')
            ->paginate(25)
            ->withQueryString();

        return view('admin.assignments.index', [
            'assignments' => $assignments,
            'sections' => $this->sectionOptions($campusIds),
        ]);
    }

    public function create(): View
    {
        $campusIds = $this->scopedCampusIds(request()->user());

        return view('admin.assignments.form', [
            'assignment' => null,
            'campuses' => $this->campusOptions($campusIds),
            'sections' => $this->sectionOptions($campusIds),
            'subjects' => Subject::where('status', 'active')->orderBy('code')->get(['id', 'code', 'name_en']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $this->assertCampusAllowed($data['campus_id']);
        $this->assertSectionInCampus($data['section_id'], $data['campus_id']);

        $assignment = Assignment::create($data);
        Audit::record('assignment.create', $assignment, null, $assignment->only(['campus_id', 'section_id', 'subject_id', 'title', 'status']), $assignment->campus_id);

        return redirect()->route('admin.assignments.index')->with('status', 'Assignment created.');
    }

    public function show(Assignment $assignment): View
    {
        $this->assertCampusAllowed($assignment->campus_id);
        $assignment->load(['section.class', 'subject', 'employee.user.profile', 'campus']);

        $enrollments = StudentEnrollment::where('section_id', $assignment->section_id)
            ->where('status', 'active')
            ->with('student.profile')
            ->orderBy('roll_no')
            ->get();
        $submissions = $assignment->submissions()->get()->keyBy('enrollment_id');

        return view('admin.assignments.show', [
            'assignment' => $assignment,
            'enrollments' => $enrollments,
            'submissions' => $submissions,
        ]);
    }

    public function storeSubmission(Request $request, Assignment $assignment): RedirectResponse
    {
        $this->assertCampusAllowed($assignment->campus_id);

        $data = $request->validate([
            'enrollment_id' => ['required', 'string'],
            'marks' => ['nullable', 'numeric', 'min:0', 'max:'.($assignment->max_marks ?? 10000)],
            'status' => ['required', Rule::in(self::SUBMISSION_STATUSES)],
        ]);

        $enrollmentOk = StudentEnrollment::whereKey($data['enrollment_id'])
            ->where('section_id', $assignment->section_id)->exists();
        abort_unless($enrollmentOk, 422, 'Enrollment does not belong to this assignment\'s section.');

        $submission = AssignmentSubmission::updateOrCreate(
            ['assignment_id' => $assignment->id, 'enrollment_id' => $data['enrollment_id']],
            [
                'marks' => $data['marks'] ?? null,
                'status' => $data['status'],
                'submitted_at' => now(),
            ]
        );

        Audit::record('assignment.submission.upsert', $submission, null, $submission->only(['marks', 'status']), $assignment->campus_id);

        return redirect()->route('admin.assignments.show', $assignment)->with('status', 'Submission recorded.');
    }

    public function grade(Request $request, Assignment $assignment, AssignmentSubmission $submission): RedirectResponse
    {
        $this->assertCampusAllowed($assignment->campus_id);
        abort_unless($submission->assignment_id === $assignment->id, 404);

        $data = $request->validate([
            'marks' => ['nullable', 'numeric', 'min:0', 'max:'.($assignment->max_marks ?? 10000)],
            'status' => ['required', Rule::in(self::SUBMISSION_STATUSES)],
        ]);

        $submission->update([
            'marks' => $data['marks'] ?? null,
            'status' => $data['status'],
            'submitted_at' => $submission->submitted_at ?? now(),
        ]);

        Audit::record('assignment.submission.grade', $submission, null, $submission->only(['marks', 'status']), $assignment->campus_id);

        return redirect()->route('admin.assignments.show', $assignment)->with('status', 'Submission updated.');
    }

    public function edit(Assignment $assignment): View
    {
        $this->assertCampusAllowed($assignment->campus_id);
        $campusIds = $this->scopedCampusIds(request()->user());

        return view('admin.assignments.form', [
            'assignment' => $assignment,
            'campuses' => $this->campusOptions($campusIds),
            'sections' => $this->sectionOptions($campusIds),
            'subjects' => Subject::where('status', 'active')->orderBy('code')->get(['id', 'code', 'name_en']),
        ]);
    }

    public function update(Request $request, Assignment $assignment): RedirectResponse
    {
        $this->assertCampusAllowed($assignment->campus_id);
        $data = $this->validated($request);
        $this->assertCampusAllowed($data['campus_id']);
        $this->assertSectionInCampus($data['section_id'], $data['campus_id']);

        $assignment->update($data);
        Audit::record('assignment.update', $assignment, null, $assignment->only(['campus_id', 'section_id', 'subject_id', 'title', 'status']), $assignment->campus_id);

        return redirect()->route('admin.assignments.index')->with('status', 'Assignment updated.');
    }

    public function destroy(Assignment $assignment): RedirectResponse
    {
        $this->assertCampusAllowed($assignment->campus_id);

        Audit::record('assignment.delete', $assignment, $assignment->only(['title']), null, $assignment->campus_id);
        $assignment->delete();

        return redirect()->route('admin.assignments.index')->with('status', 'Assignment removed.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'campus_id' => ['required', 'string'],
            'section_id' => ['required', 'string'],
            'subject_id' => ['required', 'string'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'due_on' => ['nullable', 'date'],
            'max_marks' => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'status' => ['required', Rule::in(self::STATUSES)],
        ]);
    }

    private function assertSectionInCampus(string $sectionId, string $campusId): void
    {
        $ok = Section::whereKey($sectionId)
            ->whereHas('class', fn ($q) => $q->where('campus_id', $campusId))
            ->exists();
        abort_unless($ok, 422, 'Section does not belong to the selected campus.');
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

    private function scopedCampusIds($user)
    {
        return $this->scope->applyTo(Campus::query(), $user, $user->institution_id)->pluck('id');
    }

    private function campusOptions($campusIds)
    {
        return Campus::whereIn('id', $campusIds)->orderBy('code')->get(['id', 'code', 'name_en']);
    }

    private function sectionOptions($campusIds)
    {
        return Section::whereIn('class_id', SchoolClass::whereIn('campus_id', $campusIds)->select('id'))
            ->with('class:id,campus_id,name_en')
            ->orderBy('name')->get(['id', 'class_id', 'academic_year_id', 'name']);
    }
}
