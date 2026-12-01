<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campus;
use App\Models\Homework;
use App\Models\HomeworkSubmission;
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

class HomeworkController extends Controller
{
    public const SUBMISSION_STATUSES = ['submitted', 'graded', 'returned'];

    public function __construct(private CampusScopeService $scope) {}

    public function index(): View
    {
        $campusIds = $this->scopedCampusIds(request()->user());

        $items = Homework::whereHas('section.class', fn ($q) => $q->whereIn('campus_id', $campusIds))
            ->with(['section.class', 'subject', 'employee.user.profile'])
            ->when(request('section_id'), fn ($q, $v) => $q->where('section_id', $v))
            ->orderByDesc('due_on')
            ->paginate(25)
            ->withQueryString();

        return view('admin.homework.index', [
            'items' => $items,
            'sections' => $this->sectionOptions($campusIds),
        ]);
    }

    public function create(): View
    {
        $campusIds = $this->scopedCampusIds(request()->user());

        return view('admin.homework.form', [
            'homework' => null,
            'sections' => $this->sectionOptions($campusIds),
            'subjects' => Subject::where('status', 'active')->orderBy('code')->get(['id', 'code', 'name_en']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $this->assertSectionCampus($data['section_id']);

        $homework = Homework::create($data);

        Audit::record('homework.create', $homework, null, $homework->only(['section_id', 'subject_id', 'title', 'due_on']), $this->campusOf($homework->section_id));

        return redirect()->route('admin.homework.index')->with('status', 'Homework created.');
    }

    /** Submission roster for one homework item — campus-scoped. */
    public function show(Homework $homework): View
    {
        $this->assertSectionCampus($homework->section_id);
        $homework->load(['section.class', 'subject', 'employee.user.profile']);

        $enrollments = StudentEnrollment::where('section_id', $homework->section_id)
            ->where('status', 'active')
            ->with('student.profile')
            ->orderBy('roll_no')
            ->get();
        $submissions = $homework->submissions()->get()->keyBy('enrollment_id');

        return view('admin.homework.show', [
            'homework' => $homework,
            'enrollments' => $enrollments,
            'submissions' => $submissions,
        ]);
    }

    public function storeSubmission(Request $request, Homework $homework): RedirectResponse
    {
        $this->assertSectionCampus($homework->section_id);

        $data = $request->validate([
            'enrollment_id' => ['required', 'string'],
            'marks' => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'status' => ['required', Rule::in(self::SUBMISSION_STATUSES)],
        ]);

        $enrollmentOk = StudentEnrollment::whereKey($data['enrollment_id'])
            ->where('section_id', $homework->section_id)->exists();
        abort_unless($enrollmentOk, 422, 'Enrollment does not belong to this homework\'s section.');

        $submission = HomeworkSubmission::updateOrCreate(
            ['homework_id' => $homework->id, 'enrollment_id' => $data['enrollment_id']],
            [
                'marks' => $data['marks'] ?? null,
                'status' => $data['status'],
                'submitted_at' => now(),
            ]
        );

        Audit::record('homework.submission.upsert', $submission, null, $submission->only(['marks', 'status']), $this->campusOf($homework->section_id));

        return redirect()->route('admin.homework.show', $homework)->with('status', 'Submission recorded.');
    }

    public function grade(Request $request, Homework $homework, HomeworkSubmission $submission): RedirectResponse
    {
        $this->assertSectionCampus($homework->section_id);
        abort_unless($submission->homework_id === $homework->id, 404);

        $data = $request->validate([
            'marks' => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'status' => ['required', Rule::in(self::SUBMISSION_STATUSES)],
        ]);

        $submission->update([
            'marks' => $data['marks'] ?? null,
            'status' => $data['status'],
            'submitted_at' => $submission->submitted_at ?? now(),
        ]);

        Audit::record('homework.submission.grade', $submission, null, $submission->only(['marks', 'status']), $this->campusOf($homework->section_id));

        return redirect()->route('admin.homework.show', $homework)->with('status', 'Submission updated.');
    }

    public function edit(Homework $homework): View
    {
        $this->assertSectionCampus($homework->section_id);
        $campusIds = $this->scopedCampusIds(request()->user());

        return view('admin.homework.form', [
            'homework' => $homework,
            'sections' => $this->sectionOptions($campusIds),
            'subjects' => Subject::where('status', 'active')->orderBy('code')->get(['id', 'code', 'name_en']),
        ]);
    }

    public function update(Request $request, Homework $homework): RedirectResponse
    {
        $this->assertSectionCampus($homework->section_id);
        $data = $this->validated($request);
        $this->assertSectionCampus($data['section_id']);

        $homework->update($data);
        Audit::record('homework.update', $homework, null, $data, $this->campusOf($homework->section_id));

        return redirect()->route('admin.homework.index')->with('status', 'Homework updated.');
    }

    public function destroy(Homework $homework): RedirectResponse
    {
        $this->assertSectionCampus($homework->section_id);

        Audit::record('homework.delete', $homework, $homework->only(['title']), null, $this->campusOf($homework->section_id));
        $homework->delete();

        return redirect()->route('admin.homework.index')->with('status', 'Homework removed.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'section_id' => ['required', 'string'],
            'subject_id' => ['required', 'string'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'due_on' => ['nullable', 'date'],
        ]);
    }

    private function campusOf(string $sectionId): ?string
    {
        return Section::find($sectionId)?->class?->campus_id;
    }

    private function assertSectionCampus(string $sectionId): void
    {
        $campusId = $this->campusOf($sectionId);
        abort_unless($campusId, 404);
        $this->assertCampusAllowed($campusId);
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

    private function sectionOptions($campusIds)
    {
        return Section::whereIn('class_id', SchoolClass::whereIn('campus_id', $campusIds)->select('id'))
            ->with('class:id,campus_id,name_en')
            ->orderBy('name')->get(['id', 'class_id', 'academic_year_id', 'name']);
    }
}
