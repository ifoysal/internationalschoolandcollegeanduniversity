<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campus;
use App\Models\Exam;
use App\Models\ExaminationSession;
use App\Models\ResultApprovalHistory;
use App\Models\ResultCorrection;
use App\Models\StudentExamResult;
use App\Services\CampusScopeService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ResultCorrectionController extends Controller
{
    private const EDITABLE_KEYS = ['gpa', 'total_marks', 'result_status', 'rank'];

    private const RESULT_STATUSES = ['pass', 'fail', 'absent', 'withheld'];

    public function __construct(private CampusScopeService $scope) {}

    public function index(ExaminationSession $examinationSession, Exam $exam): View
    {
        $this->assertAccess($exam, $examinationSession);

        $corrections = ResultCorrection::where('exam_id', $exam->id)
            ->with(['studentExamResult.candidate.enrollment.student.profile', 'requestedBy'])
            ->orderByDesc('created_at')
            ->paginate(25)
            ->withQueryString();

        return view('admin.result-corrections.index', [
            'exam' => $exam,
            'session' => $examinationSession,
            'corrections' => $corrections,
            'results' => StudentExamResult::whereIn('candidate_id', $exam->candidates()->pluck('id'))
                ->where('calc_version', 'v1')
                ->with('candidate.enrollment.student.profile')->get(),
            'canApprove' => request()->user()->hasPermission('results.approve'),
        ]);
    }

    public function store(Request $request, ExaminationSession $examinationSession, Exam $exam): RedirectResponse
    {
        $this->assertAccess($exam, $examinationSession);

        $data = $request->validate([
            'student_exam_result_id' => ['required', 'string'],
            'gpa' => ['nullable', 'numeric', 'min:0', 'max:4'],
            'total_marks' => ['nullable', 'numeric', 'min:0'],
            'result_status' => ['nullable', Rule::in(self::RESULT_STATUSES)],
            'rank' => ['nullable', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'max:2000'],
        ]);

        $result = StudentExamResult::whereKey($data['student_exam_result_id'])
            ->whereIn('candidate_id', $exam->candidates()->pluck('id'))
            ->where('calc_version', 'v1')
            ->firstOrFail();

        $newValues = array_intersect_key($data, array_flip(self::EDITABLE_KEYS));
        $newValues = array_filter($newValues, fn ($v) => $v !== null);
        abort_if($newValues === [], 422, 'Provide at least one corrected value.');

        $correction = ResultCorrection::create([
            'exam_id' => $exam->id,
            'student_exam_result_id' => $result->id,
            'old_values' => $result->only(self::EDITABLE_KEYS),
            'new_values' => $newValues,
            'reason' => $data['reason'],
            'requested_by' => $request->user()->id,
            'status' => 'pending',
        ]);

        Audit::record('result_correction.request', $correction, null, ['exam_id' => $exam->id, 'student_exam_result_id' => $result->id], $examinationSession->campus_id);

        return redirect()->route('admin.result-corrections.index', [$examinationSession, $exam])
            ->with('status', 'Correction requested.');
    }

    public function decide(Request $request, ResultCorrection $resultCorrection): RedirectResponse
    {
        $exam = $resultCorrection->exam;
        $session = $exam?->session;
        abort_unless($session, 404);
        $this->assertAccess($exam, $session);
        abort_unless($resultCorrection->status === 'pending', 403);

        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($resultCorrection, $data, $session) {
            if ($data['decision'] === 'approved' && $resultCorrection->student_exam_result_id) {
                $resultCorrection->studentExamResult?->update($resultCorrection->new_values ?? []);
            }
            $resultCorrection->update(['status' => $data['decision'] === 'approved' ? 'approved' : 'rejected']);

            ResultApprovalHistory::create([
                'exam_id' => $resultCorrection->exam_id,
                'actor_id' => request()->user()->id,
                'action' => 'result_correction.'.$data['decision'],
                'note' => trim(($data['note'] ?? '').' — '.$resultCorrection->reason),
            ]);
        });

        Audit::record('result_correction.'.$data['decision'], $resultCorrection, ['status' => 'pending'], ['status' => $resultCorrection->status], $session->campus_id);

        return redirect()->route('admin.result-corrections.index', [$session, $exam])
            ->with('status', 'Correction '.$data['decision'].'.');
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
