<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ExamRequest;
use App\Http\Requests\Admin\ExamSubjectRequest;
use App\Models\AssessmentScheme;
use App\Models\Campus;
use App\Models\Exam;
use App\Models\ExamAssessmentComponent;
use App\Models\ExamCandidate;
use App\Models\ExamSubject;
use App\Models\ExaminationSession;
use App\Models\GradingScaleVersion;
use App\Models\Program;
use App\Models\Room;
use App\Models\SchoolClass;
use App\Models\StudentEnrollment;
use App\Models\Subject;
use App\Services\CampusScopeService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ExamController extends Controller
{
    public function __construct(private CampusScopeService $scope) {}

    public function create(ExaminationSession $examinationSession): View
    {
        $this->assertSessionCampus($examinationSession);

        return view('admin.exams.form', [
            'exam' => null,
            'session' => $examinationSession,
            'examTypes' => \App\Models\ExamType::orderBy('code')->get(['id', 'code', 'name_en']),
            'programs' => Program::where('campus_id', $examinationSession->campus_id)->orderBy('code')->get(['id', 'code', 'name_en']),
            'classes' => SchoolClass::where('campus_id', $examinationSession->campus_id)->orderBy('sequence')->get(['id', 'name_en']),
            'schemes' => AssessmentScheme::with('components')->orderBy('name')->get(),
            'gradingScaleVersions' => GradingScaleVersion::with('gradingScale')->orderByDesc('effective_from')->get(),
        ]);
    }

    public function store(ExamRequest $request, ExaminationSession $examinationSession): RedirectResponse
    {
        $this->assertSessionCampus($examinationSession);

        // Components are attached per exam_subject (see storeSubject) once the
        // exam's scheme is known — exam_assessment_components has no exam_id.
        $exam = Exam::create($request->validated() + ['session_id' => $examinationSession->id]);

        Audit::record('exam.create', $exam, null, $exam->only(['session_id', 'exam_type_id', 'name', 'status']), $examinationSession->campus_id);

        return redirect()->route('admin.exam-sessions.show', $examinationSession)->with('status', 'Exam created.');
    }

    public function show(ExaminationSession $examinationSession, Exam $exam): View
    {
        $this->assertExamAccess($exam, $examinationSession);
        $exam->load(['examType', 'program', 'class', 'scheme.components', 'subjects.subject', 'subjects.room', 'subjects.components.component', 'candidates.enrollment.student.profile']);

        return view('admin.exams.show', [
            'exam' => $exam,
            'session' => $examinationSession,
            'subjects' => Subject::orderBy('code')->get(['id', 'code', 'name_en']),
            'rooms' => Room::whereHas('building', fn ($q) => $q->where('campus_id', $examinationSession->campus_id))
                ->orderBy('room_no')->get(['id', 'room_no', 'type', 'capacity']),
        ]);
    }

    public function edit(ExaminationSession $examinationSession, Exam $exam): View
    {
        $this->assertExamAccess($exam, $examinationSession);

        return view('admin.exams.form', [
            'exam' => $exam,
            'session' => $examinationSession,
            'examTypes' => \App\Models\ExamType::orderBy('code')->get(['id', 'code', 'name_en']),
            'programs' => Program::where('campus_id', $examinationSession->campus_id)->orderBy('code')->get(['id', 'code', 'name_en']),
            'classes' => SchoolClass::where('campus_id', $examinationSession->campus_id)->orderBy('sequence')->get(['id', 'name_en']),
            'schemes' => AssessmentScheme::with('components')->orderBy('name')->get(),
            'gradingScaleVersions' => GradingScaleVersion::with('gradingScale')->orderByDesc('effective_from')->get(),
        ]);
    }

    public function update(ExamRequest $request, ExaminationSession $examinationSession, Exam $exam): RedirectResponse
    {
        $this->assertExamAccess($exam, $examinationSession);

        // Scheme change regenerates component rows for subjects that have none yet;
        // existing component marks config is preserved.
        $exam->update($request->validated());

        Audit::record('exam.update', $exam, null, $exam->only(['exam_type_id', 'name', 'status']), $examinationSession->campus_id);

        return redirect()->route('admin.exam-sessions.show', $examinationSession)->with('status', 'Exam updated.');
    }

    public function storeSubject(ExamSubjectRequest $request, ExaminationSession $examinationSession, Exam $exam): RedirectResponse
    {
        $this->assertExamAccess($exam, $examinationSession);

        $examSubject = ExamSubject::create($request->validated() + ['exam_id' => $exam->id]);

        // Attach scheme components to the new subject.
        if ($exam->scheme_id) {
            $scheme = AssessmentScheme::with('components')->find($exam->scheme_id);
            foreach ($scheme?->components ?? [] as $component) {
                ExamAssessmentComponent::firstOrCreate(
                    ['exam_subject_id' => $examSubject->id, 'component_id' => $component->id],
                    ['max_marks' => $component->max_marks, 'pass_marks' => $component->pass_marks]
                );
            }
        }

        Audit::record('exam_subject.create', $examSubject, null, $examSubject->only(['exam_id', 'subject_id', 'scheduled_at']), $examinationSession->campus_id);

        return redirect()->route('admin.exams.show', [$examinationSession, $exam])->with('status', 'Subject added to exam.');
    }

    public function destroySubject(ExaminationSession $examinationSession, Exam $exam, ExamSubject $examSubject): RedirectResponse
    {
        $this->assertExamAccess($exam, $examinationSession);
        abort_unless($examSubject->exam_id === $exam->id, 404);

        Audit::record('exam_subject.delete', $examSubject, $examSubject->only(['exam_id', 'subject_id']), null, $examinationSession->campus_id);
        $examSubject->delete();

        return redirect()->route('admin.exams.show', [$examinationSession, $exam])->with('status', 'Subject removed.');
    }

    public function generateCandidates(ExaminationSession $examinationSession, Exam $exam): RedirectResponse
    {
        $this->assertExamAccess($exam, $examinationSession);
        abort_unless($exam->class_id, 422, 'Exam has no class — candidates cannot be generated.');

        $created = DB::transaction(function () use ($exam, $examinationSession) {
            $enrollments = StudentEnrollment::where('class_id', $exam->class_id)
                ->where('academic_year_id', $examinationSession->academic_year_id)
                ->where('status', 'active')->pluck('id');

            $count = 0;
            foreach ($enrollments as $enrollmentId) {
                $candidate = ExamCandidate::firstOrCreate(
                    ['exam_id' => $exam->id, 'enrollment_id' => $enrollmentId]
                );
                $count += $candidate->wasRecentlyCreated ? 1 : 0;
            }

            return $count;
        });

        Audit::record('exam.candidates.generate', $exam, null, ['created' => $created], $examinationSession->campus_id);

        return redirect()->route('admin.exams.show', [$examinationSession, $exam])->with('status', "{$created} candidate(s) added.");
    }

    private function assertSessionCampus(ExaminationSession $session): void
    {
        $this->assertCampusAllowed($session->campus_id);
    }

    private function assertExamAccess(Exam $exam, ExaminationSession $session): void
    {
        abort_unless($exam->session_id === $session->id, 404);
        $this->assertCampusAllowed($session->campus_id);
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
