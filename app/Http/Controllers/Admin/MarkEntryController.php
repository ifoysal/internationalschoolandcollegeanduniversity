<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campus;
use App\Models\Exam;
use App\Models\ExamSubject;
use App\Models\ExaminationSession;
use App\Models\MarkEntry;
use App\Models\MarkModeration;
use App\Models\MarkSubmission;
use App\Services\CampusScopeService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MarkEntryController extends Controller
{
    public const MARK_STATUSES = ['entered', 'absent', 'exempt'];

public function __construct(private CampusScopeService $scope) {}

    public function sheet(ExaminationSession $examinationSession, Exam $exam, ExamSubject $examSubject): View
    {
        $this->assertAccess($exam, $examSubject, $examinationSession);

        $exam->load(['candidates.enrollment.student.profile']);
        $examSubject->load('components.component');

        $entries = MarkEntry::where('exam_subject_id', $examSubject->id)
            ->get()->keyBy(fn ($e) => $e->candidate_id.'|'.$e->component_id);

        $submission = MarkSubmission::where('exam_subject_id', $examSubject->id)->latest()->first();
        $moderations = MarkModeration::where('exam_subject_id', $examSubject->id)->with('moderatedBy')->latest()->get();

        return view('admin.marks.sheet', [
            'exam' => $exam,
            'examSubject' => $examSubject,
            'session' => $examinationSession,
            'entries' => $entries,
            'submission' => $submission,
            'moderations' => $moderations,
            'markStatuses' => self::MARK_STATUSES,
            'editable' => ! in_array($exam->status, ['completed', 'cancelled'], true),
        ]);
    }

    public function update(Request $request, ExaminationSession $examinationSession, Exam $exam, ExamSubject $examSubject): RedirectResponse
    {
        $this->assertAccess($exam, $examSubject, $examinationSession);
        abort_if(in_array($exam->status, ['completed', 'cancelled'], true), 403);

        $components = $examSubject->components()->with('component')->get();
        $candidateIds = $exam->candidates()->pluck('id')->all();

        $rules = [
            'statuses' => ['required', 'array'],
            'statuses.*' => [\Illuminate\Validation\Rule::in(self::MARK_STATUSES)],
            'marks' => ['nullable', 'array'],
        ];
        foreach ($candidateIds as $cid) {
            foreach ($components as $ac) {
                $rules["marks.{$cid}.{$ac->component_id}"] = ['nullable', 'numeric', 'min:0', 'max:'.$ac->max_marks];
            }
        }
        $data = $request->validate($rules);

        DB::transaction(function () use ($data, $examSubject, $components, $candidateIds) {
            foreach ($candidateIds as $cid) {
                $status = $data['statuses'][$cid] ?? 'entered';
                foreach ($components as $ac) {
                    $marks = $data['marks'][$cid][$ac->component_id] ?? null;
                    MarkEntry::updateOrCreate(
                        [
                            'candidate_id' => $cid,
                            'exam_subject_id' => $examSubject->id,
                            'component_id' => $ac->component_id,
                        ],
                        [
                            'marks' => $status === 'entered' ? $marks : null,
                            'mark_status' => $status,
                            'entered_by' => request()->user()->id,
                        ]
                    );
                }
            }
        });

        Audit::record('mark_entries.update', $examSubject, null, ['exam_id' => $exam->id], $examinationSession->campus_id);

        return redirect()->route('admin.marks.sheet', [$examinationSession, $exam, $examSubject])->with('status', 'Marks saved.');
    }

    public function submit(Request $request, ExaminationSession $examinationSession, Exam $exam, ExamSubject $examSubject): RedirectResponse
    {
        $this->assertAccess($exam, $examSubject, $examinationSession);

        $submission = MarkSubmission::updateOrCreate(
            ['exam_subject_id' => $examSubject->id],
            ['submitted_by' => $request->user()->id, 'submitted_at' => now(), 'status' => 'submitted']
        );

        Audit::record('mark_sheet.submit', $submission, null, ['exam_subject_id' => $examSubject->id], $examinationSession->campus_id);

        return redirect()->route('admin.marks.sheet', [$examinationSession, $exam, $examSubject])->with('status', 'Mark sheet submitted.');
    }

    public function moderate(Request $request, ExaminationSession $examinationSession, Exam $exam, ExamSubject $examSubject): RedirectResponse
    {
        $this->assertAccess($exam, $examSubject, $examinationSession);

        $data = $request->validate([
            'delta' => ['required', 'numeric'],
            'reason' => ['required', 'string', 'max:2000'],
        ]);

        $moderation = MarkModeration::create($data + [
            'exam_subject_id' => $examSubject->id,
            'moderated_by' => $request->user()->id,
        ]);

        Audit::record('mark_sheet.moderate', $moderation, null, $data, $examinationSession->campus_id);

        return redirect()->route('admin.marks.sheet', [$examinationSession, $exam, $examSubject])->with('status', 'Moderation recorded.');
    }

    private function assertAccess(Exam $exam, ExamSubject $examSubject, ExaminationSession $session): void
    {
        abort_unless($exam->session_id === $session->id && $examSubject->exam_id === $exam->id, 404);
        $user = request()->user();
        abort_unless(
            $this->scope->canAccess($user, $session->campus_id)
                && Campus::whereKey($session->campus_id)->where('institution_id', $user->institution_id)->exists(),
            403
        );
    }
}
