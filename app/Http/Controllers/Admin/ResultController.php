<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campus;
use App\Models\Exam;
use App\Models\ExamCandidate;
use App\Models\ExaminationSession;
use App\Models\GradingScale;
use App\Models\GradingScaleVersion;
use App\Models\MarkEntry;
use App\Models\ResultPublication;
use App\Models\StudentExamResult;
use App\Models\StudentSubjectResult;
use App\Services\CampusScopeService;
use App\Support\Audit;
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

        $scaleVersion = $this->resolveScaleVersion($exam);
        abort_unless($scaleVersion, 422, 'No grading scale resolved for this exam.');
        $rules = $scaleVersion->rules()->orderBy('min_percent')->get();

        $exam->load(['subjects.components', 'candidates']);
        $examSubjectIds = $exam->subjects->pluck('id');

        $calculated = DB::transaction(function () use ($exam, $examSubjectIds, $rules) {
            $count = 0;

            foreach ($exam->candidates as $candidate) {
                $gradePoints = [];
                $allPass = true;
                $examTotal = 0.0;

                foreach ($examSubjectIds as $examSubjectId) {
                    $entries = MarkEntry::where('candidate_id', $candidate->id)
                        ->where('exam_subject_id', $examSubjectId)->get();
                    if ($entries->isEmpty()) {
                        continue;
                    }

                    $config = $exam->subjects->firstWhere('id', $examSubjectId);
                    $maxTotal = $config?->components->sum('max_marks') ?? 0;
                    $passTotal = $config?->components->sum('pass_marks') ?? 0;

                    $total = $entries->sum(fn ($e) => $e->mark_status === 'entered' ? (float) $e->marks : 0.0);
                    $examTotal += $total;
                    $percent = $maxTotal > 0 ? ($total / $maxTotal) * 100 : 0;
                    $grade = $this->gradeFor($rules, $percent);

                    $isPass = $passTotal > 0 ? $total >= $passTotal : ($grade['grade_point'] ?? 0) > 0;
                    if (! $isPass) {
                        $allPass = false;
                    }
                    if ($grade['grade_point'] !== null) {
                        $gradePoints[] = (float) $grade['grade_point'];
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

                $gpa = $gradePoints ? round(array_sum($gradePoints) / count($gradePoints), 2) : null;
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

        return redirect()->route('admin.results.index', [$examinationSession, $exam])->with('status', 'Results published.');
    }

    private function resolveScaleVersion(Exam $exam): ?GradingScaleVersion
    {
        if ($exam->grading_scale_version_id) {
            return GradingScaleVersion::with('rules')->find($exam->grading_scale_version_id);
        }

        $scheme = $exam->scheme;
        if (! $scheme) {
            return null;
        }
        $scale = GradingScale::where('curriculum_version_id', $scheme->curriculum_version_id)->first();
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
