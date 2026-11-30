<?php

namespace App\Http\Controllers\SelfService;

use App\Http\Controllers\Controller;
use App\Models\ExamCandidate;
use App\Models\LeaveApplication;
use App\Models\ResultPublication;
use App\Models\StudentExamResult;
use App\Models\StudentSubjectResult;
use App\Models\EmployeeDocument;
use App\Models\StudentDocument;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Services\SelfServiceService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MeController extends Controller
{
    public function __construct(private SelfServiceService $selfService) {}

    public function dashboard(Request $request): View
    {
        return view('self.dashboard', [
            'user' => $request->user()->loadMissing('profile'),
            'data' => $this->selfService->data($request->user()),
        ]);
    }

    /** Mark all of the user's notice recipients as read. */
    public function markNoticesRead(Request $request): RedirectResponse
    {
        \App\Models\NoticeRecipient::query()
            ->where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return redirect()->route('self.dashboard')->with('status', __('portal.self.notices_marked_read'));
    }

    public function applyLeave(Request $request): RedirectResponse
    {
        $user = $request->user();

        $employee = \App\Models\Employee::query()
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->firstOrFail();

        $data = $request->validate([
            'leave_type_id' => ['required', 'exists:leave_types,id'],
            'from_date' => ['required', 'date'],
            'to_date' => ['required', 'date', 'after_or_equal:from_date'],
            'reason' => ['nullable', 'string', 'max:2000'],
        ]);

        // Leave type must be institution-wide or belong to the employee's campus.
        \App\Models\LeaveType::query()
            ->whereKey($data['leave_type_id'])
            ->where(fn ($q) => $q->whereNull('campus_id')->orWhere('campus_id', $employee->campus_id))
            ->firstOrFail();

        $application = LeaveApplication::create($data + [
            'applicant_user_id' => $user->id,
            'employee_id' => $employee->id,
            'status' => 'pending',
        ]);

        Audit::record('leave.apply', $application, null, $application->only(['employee_id', 'leave_type_id', 'from_date', 'to_date', 'status']), $employee->campus_id);

        // Return to whichever portal dashboard the form was submitted from
        // (self / teacher / staff); fall back to the self dashboard.
        return redirect()->back(fallback: route('self.dashboard'))->with('status', __('portal.self.leave_submitted'));
    }

    /**
     * Subject-wise result card. Only visible once the exam's results have
     * been formally published, and only to the student or a verified guardian.
     */
    public function resultCard(Request $request, ExamCandidate $candidate): View
    {
        $candidate->load(['exam.session', 'exam.examType', 'enrollment.student.profile', 'enrollment.student.guardians']);

        $student = $candidate->enrollment?->student;
        abort_unless($student, 404);
        abort_unless(
            in_array($student->id, $this->selfService->visibleStudentIds($request->user()), true),
            404,
        );

        $exam = $candidate->exam;
        abort_unless(
            ResultPublication::query()->where('exam_id', $exam->id)->whereNotNull('published_at')->exists(),
            404,
        );

        $subjectResults = StudentSubjectResult::query()
            ->where('candidate_id', $candidate->id)
            ->with('examSubject.subject:id,name_en,code')
            ->orderBy('exam_subject_id')
            ->get();

        $overall = StudentExamResult::query()->where('candidate_id', $candidate->id)->first();

        return view('self.result-card', [
            'user' => $request->user()->loadMissing('profile'),
            'student' => $student,
            'candidate' => $candidate,
            'exam' => $exam,
            'subjectResults' => $subjectResults,
            'overall' => $overall,
        ]);
    }

    /**
     * Download a student's uploaded document. Visible to the student
     * themselves or a verified guardian — same scope as the dashboard.
     */
    public function downloadStudentDocument(Request $request, StudentDocument $document): StreamedResponse
    {
        $document->loadMissing(['file', 'student']);
        abort_unless($document->file, 404);
        abort_unless(
            in_array($document->student_id, $this->selfService->visibleStudentIds($request->user()), true),
            404,
        );

        $this->logFileAccess($document->file->id);

        return Storage::disk($document->file->disk)->download(
            $document->file->path,
            $document->file->original_name,
        );
    }

    /** Download an employee's uploaded document — own records only. */
    public function downloadEmployeeDocument(Request $request, EmployeeDocument $document): StreamedResponse
    {
        $document->loadMissing(['file', 'employee']);
        abort_unless($document->file, 404);
        abort_unless(
            $document->employee?->user_id === $request->user()->id,
            404,
        );

        $this->logFileAccess($document->file->id);

        return Storage::disk($document->file->disk)->download(
            $document->file->path,
            $document->file->original_name,
        );
    }

    private function logFileAccess(string $fileId): void
    {
        \App\Models\FileAccessLog::create([
            'file_upload_id' => $fileId,
            'user_id' => auth()->id(),
            'action' => 'download',
            'ip' => request()->ip(),
        ]);
    }
}
