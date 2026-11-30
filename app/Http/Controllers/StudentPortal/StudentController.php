<?php

namespace App\Http\Controllers\StudentPortal;

use App\Http\Controllers\Controller;
use App\Models\NoticeRecipient;
use App\Services\SelfServiceService;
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

    public function markNoticesRead(Request $request): RedirectResponse
    {
        NoticeRecipient::query()
            ->where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return redirect()->back()->with('status', __('portal.self.notices_marked_read'));
    }
}
