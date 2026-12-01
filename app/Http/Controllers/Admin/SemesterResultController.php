<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicTerm;
use App\Models\Campus;
use App\Models\CurriculumSubject;
use App\Models\Exam;
use App\Models\ExamCandidate;
use App\Models\ResultPublication;
use App\Models\SemesterResult;
use App\Models\StudentEnrollment;
use App\Models\StudentExamResult;
use App\Models\StudentSubjectResult;
use App\Models\TranscriptRecord;
use App\Services\CampusScopeService;
use App\Support\Audit;
use App\Support\PdfFonts;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SemesterResultController extends Controller
{
    private const CALC_VERSION = 'v1';

    private const STANDING = [
        3.5 => 'excellent',
        3.0 => 'very_good',
        2.0 => 'good',
        1.0 => 'satisfactory',
    ];

    public function __construct(private CampusScopeService $scope) {}

    public function terms(): View
    {
        $user = request()->user();
        $terms = AcademicTerm::whereHas('academicYear', fn ($q) => $q->where('institution_id', $user->institution_id))
            ->with('academicYear')
            ->orderBy('sequence')
            ->get()
            ->groupBy(fn ($t) => $t->academicYear?->name ?? '—');

        return view('admin.semester-results.terms', ['termsByYear' => $terms]);
    }

    public function index(AcademicTerm $academicTerm): View
    {
        $this->assertTermAccess($academicTerm);

        $results = SemesterResult::where('term_id', $academicTerm->id)
            ->whereHas('enrollment', fn ($q) => $q->whereIn('campus_id', $this->scopedCampusIds(request()->user())))
            ->with(['enrollment.student.profile', 'enrollment.program'])
            ->orderBy('created_at')
            ->paginate(30);

        return view('admin.semester-results.index', [
            'term' => $academicTerm,
            'results' => $results,
        ]);
    }

    public function calculate(AcademicTerm $academicTerm): RedirectResponse
    {
        $this->assertTermAccess($academicTerm);
        $campusIds = $this->scopedCampusIds(request()->user());

        $examIds = Exam::whereHas('session', fn ($q) => $q
            ->where('term_id', $academicTerm->id)
            ->whereIn('campus_id', $campusIds))
            ->pluck('id');

        $publishedIds = ResultPublication::whereIn('exam_id', $examIds)->pluck('exam_id');
        abort_if($publishedIds->isEmpty(), 422, 'No published exam results found for this term.');

        $candidateIds = ExamCandidate::whereIn('exam_id', $publishedIds)->pluck('id');

        $examResults = StudentExamResult::where('calc_version', self::CALC_VERSION)
            ->whereIn('candidate_id', $candidateIds)
            ->whereNotNull('gpa')
            ->with('candidate.enrollment.program.curriculumVersion')
            ->get();

        $byEnrollment = $examResults->groupBy(fn ($r) => $r->candidate?->enrollment_id)->filter();

        // Issued transcripts are immutable — skip enrollments whose
        // transcript has already been generated for this term's data.
        $transcripted = TranscriptRecord::whereIn('enrollment_id', $byEnrollment->keys()->all())
            ->pluck('enrollment_id')->all();

        $computed = DB::transaction(function () use ($byEnrollment, $academicTerm, $candidateIds, $transcripted) {
            $count = 0;

            foreach ($byEnrollment as $enrollmentId => $rows) {
                if (in_array($enrollmentId, $transcripted, true)) {
                    continue;
                }
                $enrollment = $rows->first()->candidate->enrollment;
                $gpa = round($rows->avg(fn ($r) => (float) $r->gpa), 2);

                // CGPA = mean of this term's GPA and all previously computed term GPAs.
                $priorGpas = SemesterResult::where('enrollment_id', $enrollmentId)
                    ->where('term_id', '!=', $academicTerm->id)
                    ->whereNotNull('gpa')->pluck('gpa')->map(fn ($v) => (float) $v)->all();
                $all = array_merge($priorGpas, [$gpa]);
                $cgpa = round(array_sum($all) / count($all), 2);

                $credits = $this->creditsEarned($enrollmentId, $candidateIds, $enrollment?->program?->curriculum_version_id);

                SemesterResult::updateOrCreate(
                    ['enrollment_id' => $enrollmentId, 'term_id' => $academicTerm->id],
                    [
                        'gpa' => $gpa,
                        'cgpa' => $cgpa,
                        'credits_earned' => $credits,
                        'standing' => $this->standingFor($cgpa),
                    ]
                );
                $count++;
            }

            return $count;
        });

        Audit::record('semester_results.calculate', $academicTerm, null, ['term_id' => $academicTerm->id, 'enrollments' => $computed]);

        return redirect()->route('admin.semester-results.index', $academicTerm)
            ->with('status', "Computed semester results for {$computed} enrollment(s).");
    }

    public function transcripts(): View
    {
        $campusIds = $this->scopedCampusIds(request()->user());

        $records = TranscriptRecord::whereHas('enrollment', fn ($q) => $q->whereIn('campus_id', $campusIds))
            ->with(['enrollment.student.profile', 'enrollment.program', 'issuedBy'])
            ->orderByDesc('issued_at')
            ->paginate(30);

        return view('admin.transcripts.index', ['records' => $records]);
    }

    /** Official transcript PDF for an issued TranscriptRecord. */
    public function transcriptPdf(TranscriptRecord $transcriptRecord)
    {
        $record = TranscriptRecord::with([
            'enrollment.student.profile',
            'enrollment.program',
            'enrollment.campus.institution',
            'enrollment.academicYear',
            'issuedBy',
        ])->findOrFail($transcriptRecord->id);

        $enrollment = $record->enrollment;
        abort_unless($this->scope->canAccess(request()->user(), $enrollment->campus_id), 403);

        $results = SemesterResult::where('enrollment_id', $enrollment->id)
            ->with('term.academicYear')
            ->get()
            ->sortBy(fn ($r) => $r->term?->academicYear?->starts_on?->toDateString() ?? '')
            ->values();

        PdfFonts::ensure();
        $pdf = Pdf::loadView('admin.transcripts.pdf', [
            'record' => $record,
            'enrollment' => $enrollment,
            'results' => $results,
        ])->setPaper('a4');

        return $pdf->stream($record->document_no.'.pdf');
    }

    public function issueTranscript(Request $request): RedirectResponse
    {
        $data = $request->validate(['enrollment_id' => ['required', 'string']]);

        $enrollment = StudentEnrollment::with('campus')->findOrFail($data['enrollment_id']);
        abort_unless($this->scope->canAccess(request()->user(), $enrollment->campus_id), 403);

        $record = TranscriptRecord::create([
            'enrollment_id' => $enrollment->id,
            'document_no' => 'TR-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)),
            'issued_by' => $request->user()->id,
            'issued_at' => now(),
        ]);

        Audit::record('transcript.issue', $record, null, ['document_no' => $record->document_no], $enrollment->campus_id);

        return redirect()->route('admin.transcripts.index')->with('status', 'Transcript issued: '.$record->document_no);
    }

    private function creditsEarned(string $enrollmentId, $candidateIds, ?string $curriculumVersionId): ?float
    {
        if (! $curriculumVersionId) {
            return null;
        }

        $passedSubjectIds = StudentSubjectResult::whereIn('candidate_id', $candidateIds)
            ->where('is_pass', true)
            ->whereHas('candidate', fn ($q) => $q->where('enrollment_id', $enrollmentId))
            ->with('examSubject:id,subject_id')
            ->get()
            ->map(fn ($r) => $r->examSubject?->subject_id)
            ->filter()->unique()->values();

        if ($passedSubjectIds->isEmpty()) {
            return 0.0;
        }

        return (float) CurriculumSubject::where('curriculum_version_id', $curriculumVersionId)
            ->whereIn('subject_id', $passedSubjectIds)
            ->sum('credit_hours');
    }

    private function standingFor(float $cgpa): string
    {
        foreach (self::STANDING as $min => $label) {
            if ($cgpa >= $min) {
                return $label;
            }
        }

        return 'needs_improvement';
    }

    private function assertTermAccess(AcademicTerm $term): void
    {
        $user = request()->user();
        abort_unless(
            $term->academicYear?->institution_id === $user->institution_id,
            403
        );
    }

    private function scopedCampusIds($user)
    {
        return $this->scope->applyTo(Campus::query(), $user, $user->institution_id)->pluck('id');
    }
}
