<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campus;
use App\Models\CurriculumSubject;
use App\Models\Exam;
use App\Models\ExamCandidate;
use App\Models\ExaminationSession;
use App\Models\GradingScale;
use App\Models\GradingScaleVersion;
use App\Models\MarkEntry;
use App\Models\Notice;
use App\Models\NoticeRecipient;
use App\Models\ResultPublication;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\StudentExamResult;
use App\Models\StudentSubjectResult;
use App\Services\CampusScopeService;
use App\Support\Audit;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ResultController extends Controller
{
    private const CALC_VERSION = 'v1';

    public function __construct(private CampusScopeService $scope) {}

    public function index(ExaminationSession $examinationSession, Exam $exam): View
    {
        $this->assertAccess($exam, $examinationSession);

        $exam->load(['candidates.enrollment.student.profile', 'subjects.subject']);
        $results = StudentExamResult::whereIn('candidate_id', $exam->candidates->pluck('id'))
            ->where('calc_version', self::CALC_VERSION)
            ->get()->keyBy('candidate_id');
        $subjectResults = StudentSubjectResult::whereIn('candidate_id', $exam->candidates->pluck('id'))
            ->where('calc_version', self::CALC_VERSION)
            ->get()->groupBy('candidate_id');
        $publication = ResultPublication::where('exam_id', $exam->id)->latest()->first();

        return view('admin.results.index', [
            'exam' => $exam,
            'session' => $examinationSession,
            'results' => $results,
            'subjectResults' => $subjectResults,
            'publication' => $publication,
        ]);
    }

    public function calculate(ExaminationSession $examinationSession, Exam $exam): RedirectResponse
    {
        $this->assertAccess($exam, $examinationSession);
        abort_if(in_array($exam->status, ['cancelled'], true), 403);
        // Published results are immutable — corrections go through the
        // result-correction workflow, never a silent recalculation.
        abort_if(
            ResultPublication::where('exam_id', $exam->id)->exists(),
            422,
            'Results are already published. Use the correction workflow to amend them.'
        );

        $scaleVersion = $this->resolveScaleVersion($exam);
        abort_unless($scaleVersion, 422, 'No grading scale resolved for this exam.');
        $rules = $scaleVersion->rules()->orderBy('min_percent')->get();

        $exam->load(['subjects.components', 'subjects.subject', 'candidates', 'scheme']);
        $examSubjectIds = $exam->subjects->pluck('id');
        $candidateIds = $exam->candidates->pluck('id');

        // One query for all mark entries, grouped in memory — avoids an
        // N+1 across candidates × subjects.
        $entriesByCandidate = MarkEntry::whereIn('candidate_id', $candidateIds)
            ->whereIn('exam_subject_id', $examSubjectIds)
            ->get()
            ->groupBy('candidate_id')
            ->map(fn ($rows) => $rows->groupBy('exam_subject_id'));

        // Credit hours per subject for credit-weighted GPA (curriculum
        // version comes from the exam's assessment scheme).
        $creditBySubject = $this->creditHoursBySubject($exam);

        $calculated = DB::transaction(function () use ($exam, $examSubjectIds, $rules, $entriesByCandidate, $creditBySubject, $candidateIds) {
            $count = 0;

            foreach ($exam->candidates as $candidate) {
                $gradePoints = [];
                $weightedPoints = 0.0;
                $weightedCredits = 0.0;
                $allPass = true;
                $examTotal = 0.0;

                foreach ($examSubjectIds as $examSubjectId) {
                    $entries = $entriesByCandidate->get($candidate->id, collect())->get($examSubjectId, collect());
                    if ($entries->isEmpty()) {
                        continue;
                    }

                    $config = $exam->subjects->firstWhere('id', $examSubjectId);
                    $maxTotal = $config?->components->sum('max_marks') ?? 0;
                    $passTotal = $config?->components->sum('pass_marks') ?? 0;
                    $subjectId = $config?->subject_id;
                    $credits = (float) ($creditBySubject[$subjectId] ?? 0);

                    $total = $entries->sum(fn ($e) => $e->mark_status === 'entered' ? (float) $e->marks : 0.0);
                    $examTotal += $total;
                    $percent = $maxTotal > 0 ? ($total / $maxTotal) * 100 : 0;
                    $grade = $this->gradeFor($rules, $percent);

                    $isPass = $passTotal > 0 ? $total >= $passTotal : ($grade['grade_point'] ?? 0) > 0;
                    if (! $isPass) {
                        $allPass = false;
                    }
                    if ($grade['grade_point'] !== null) {
                        $gp = (float) $grade['grade_point'];
                        $gradePoints[] = $gp;
                        if ($credits > 0) {
                            $weightedPoints += $gp * $credits;
                            $weightedCredits += $credits;
                        }
                    }

                    StudentSubjectResult::updateOrCreate(
                        [
                            'candidate_id' => $candidate->id,
                            'exam_subject_id' => $examSubjectId,
                            'calc_version' => self::CALC_VERSION,
                        ],
                        [
                            'total_marks' => $total,
                            'letter' => $grade['letter'],
                            'grade_point' => $grade['grade_point'],
                            'is_pass' => $isPass,
                        ]
                    );
                    $count++;
                }

                // Credit-weighted GPA when credit data exists; otherwise
                // fall back to the simple mean of grade points.
                $gpa = $weightedCredits > 0
                    ? round($weightedPoints / $weightedCredits, 2)
                    : ($gradePoints ? round(array_sum($gradePoints) / count($gradePoints), 2) : null);

                StudentExamResult::updateOrCreate(
                    ['candidate_id' => $candidate->id, 'calc_version' => self::CALC_VERSION],
                    [
                        'total_marks' => $examTotal,
                        'gpa' => $gpa,
                        'result_status' => $allPass ? 'pass' : 'fail',
                    ]
                );
            }

            return $count;
        });

        Audit::record('exam_results.calculate', $exam, null, ['subject_results' => $calculated, 'scale_version' => $scaleVersion->id], $examinationSession->campus_id);

        return redirect()->route('admin.results.index', [$examinationSession, $exam])->with('status', "Calculated {$calculated} subject result(s).");
    }

    public function publish(ExaminationSession $examinationSession, Exam $exam): RedirectResponse
    {
        $this->assertAccess($exam, $examinationSession);

        $hasResults = StudentExamResult::whereIn('candidate_id', $exam->candidates()->pluck('id'))
            ->where('calc_version', self::CALC_VERSION)->exists();
        abort_unless($hasResults, 422, 'Calculate results before publishing.');

        $publication = ResultPublication::updateOrCreate(
            ['exam_id' => $exam->id],
            ['approved_by' => request()->user()->id, 'approved_at' => now(), 'published_at' => now()]
        );

        Audit::record('exam_results.publish', $publication, null, ['exam_id' => $exam->id], $examinationSession->campus_id);

        if (Settings::bool('academic_result_publish_notify', false, request()->user()->institution_id)) {
            $this->notifyStudents($exam, $examinationSession);
        }

        return redirect()->route('admin.results.index', [$examinationSession, $exam])->with('status', 'Results published.');
    }

    /**
     * Fan out a published internal notice to every student candidate so the
     * self-service portal surfaces the publication.
     */
    private function notifyStudents(Exam $exam, ExaminationSession $session): void
    {
        $user = request()->user();

        $enrollmentIds = $exam->candidates()->pluck('enrollment_id');
        $userIds = Student::whereIn('id', StudentEnrollment::whereIn('id', $enrollmentIds)->pluck('student_id'))
            ->whereNotNull('user_id')->pluck('user_id')->all();

        if ($userIds === []) {
            return;
        }

        $notice = Notice::create([
            'institution_id' => $user->institution_id,
            'campus_id' => $session->campus_id,
            'title' => 'Exam results published: '.$exam->name,
            'body' => 'Results for '.$exam->name.' have been published. Sign in to your student portal to view them.',
            'audience' => 'students',
            'status' => 'published',
            'published_at' => now(),
            'created_by' => $user->id,
        ]);

        $now = now();
        foreach (array_chunk($userIds, 500) as $chunk) {
            NoticeRecipient::insert(array_map(
                fn ($uid) => ['id' => (string) \Illuminate\Support\Str::ulid(), 'notice_id' => $notice->id, 'user_id' => $uid, 'created_at' => $now, 'updated_at' => $now],
                $chunk
            ));
        }
    }

    /**
     * subject_id => credit_hours for the exam's curriculum version.
     *
     * @return array<string, float>
     */
    private function creditHoursBySubject(Exam $exam): array
    {
        $versionId = $exam->scheme?->curriculum_version_id;
        if (! $versionId) {
            return [];
        }

        return CurriculumSubject::where('curriculum_version_id', $versionId)
            ->whereIn('subject_id', $exam->subjects->pluck('subject_id'))
            ->pluck('credit_hours', 'subject_id')
            ->map(fn ($v) => (float) $v)
            ->all();
    }

    private function resolveScaleVersion(Exam $exam): ?GradingScaleVersion
    {
        if ($exam->grading_scale_version_id) {
            return GradingScaleVersion::with('rules')->find($exam->grading_scale_version_id);
        }

        $scheme = $exam->scheme;
        $scale = null;
        if ($scheme) {
            $scale = GradingScale::where('curriculum_version_id', $scheme->curriculum_version_id)->first();
        }

        // Fall back to the institution's default grading scale.
        if (! $scale) {
            $defaultId = Settings::string('academic_default_grading_scale_id', '', request()->user()->institution_id);
            $scale = $defaultId !== '' ? GradingScale::find($defaultId) : null;
        }

        if (! $scale) {
            return null;
        }

        return $scale->versions()
            ->where(fn ($q) => $q->whereNull('effective_from')->orWhere('effective_from', '<=', now()->toDateString()))
            ->orderByDesc('effective_from')->with('rules')->first();
    }

    private function gradeFor($rules, float $percent): array
    {
        foreach ($rules as $rule) {
            if ($percent >= (float) $rule->min_percent && $percent <= (float) $rule->max_percent) {
                return ['letter' => $rule->letter, 'grade_point' => $rule->grade_point];
            }
        }

        return ['letter' => null, 'grade_point' => null];
    }

    private function assertAccess(Exam $exam, ExaminationSession $session): void
    {
        abort_unless($exam->session_id === $session->id, 404);
        $user = request()->user();
        abort_unless(
            $this->scope->canAccess($user, $session->campus_id)
                && Campus::whereKey($session->campus_id)->where('institution_id', $user->institution_id)->exists(),
            403
        );
    }
}
