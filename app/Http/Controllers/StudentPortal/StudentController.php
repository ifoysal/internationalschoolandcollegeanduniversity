<?php

namespace App\Http\Controllers\StudentPortal;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Homework;
use App\Models\HomeworkSubmission;
use App\Models\NoticeRecipient;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Services\SelfServiceService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Student portal — own enrollments, academics, fees, library and
 * notices. Scope is the student's own user account only.
 */
class StudentController extends Controller
{
    public function __construct(private SelfServiceService $selfService) {}

    public function dashboard(Request $request): View
    {
        $user = $request->user();
        $data = $this->selfService->data($user);

        return view('student.dashboard', [
            'user' => $user->loadMissing('profile'),
            'data' => $data,
            'unreadNotices' => $this->selfService->noticesQuery($user)->whereNull('notice_recipients.read_at')->count(),
        ]);
    }

    public function notices(Request $request): View
    {
        return view('student.notices.index', [
            'user' => $request->user()->loadMissing('profile'),
            'notices' => $this->selfService->noticesQuery($request->user())->paginate(15),
        ]);
    }

    /** Student submits their own assignment work (status marker + timestamp). */
    public function submitAssignment(Request $request, Assignment $assignment): RedirectResponse
    {
        $user = $request->user();

        $student = Student::query()->where('user_id', $user->id)->first();
        $enrollment = $student
            ? StudentEnrollment::where('student_id', $student->id)
                ->where('section_id', $assignment->section_id)
                ->where('status', 'active')
                ->first()
            : null;

        abort_unless($enrollment, 404);
        abort_unless($assignment->status === 'published', 422, 'Assignment is not open for submission.');

        $existing = AssignmentSubmission::where('assignment_id', $assignment->id)
            ->where('enrollment_id', $enrollment->id)
            ->first();

        abort_if($existing && ($existing->marks !== null || $existing->status === 'graded'),
            422, 'This assignment has already been graded.');

        $submission = AssignmentSubmission::updateOrCreate(
            ['assignment_id' => $assignment->id, 'enrollment_id' => $enrollment->id],
            ['status' => 'submitted', 'submitted_at' => now()]
        );

        Audit::record('assignment.submission.student_submit', $submission, null, $submission->only(['status']), $assignment->campus_id);

        return redirect()->back()->with('status', __('portal.student.submitted'));
    }

    /** Student marks their own homework as submitted (resubmittable until graded). */
    public function submitHomework(Request $request, Homework $homework): RedirectResponse
    {
        $user = $request->user();

        $student = Student::query()->where('user_id', $user->id)->first();
        $enrollment = $student
            ? StudentEnrollment::where('student_id', $student->id)
                ->where('section_id', $homework->section_id)
                ->where('status', 'active')
                ->first()
            : null;

        abort_unless($enrollment, 404);

        $existing = HomeworkSubmission::where('homework_id', $homework->id)
            ->where('enrollment_id', $enrollment->id)
            ->first();

        abort_if($existing && ($existing->marks !== null || $existing->status === 'graded'),
            422, 'This homework has already been graded.');

        $submission = HomeworkSubmission::updateOrCreate(
            ['homework_id' => $homework->id, 'enrollment_id' => $enrollment->id],
            ['status' => 'submitted', 'submitted_at' => now()]
        );

        $campusId = $homework->section?->class?->campus_id;
        Audit::record('homework.submission.student_submit', $submission, null, $submission->only(['status']), $campusId);

        return redirect()->back()->with('status', __('portal.student.submitted'));
    }

    public function markNoticesRead(Request $request): RedirectResponse
    {
        NoticeRecipient::query()
            ->where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return redirect()->back()->with('status', __('portal.self.notices_marked_read'));
    }
}
