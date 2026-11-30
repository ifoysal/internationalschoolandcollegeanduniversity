<?php

namespace App\Http\Controllers\ParentPortal;

use App\Http\Controllers\Controller;
use App\Models\NoticeRecipient;
use App\Models\Student;
use App\Services\SelfServiceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Dedicated parent/guardian portal. Scope is guardian-linked children
 * only — verified student_guardians rows owned by the user's Guardian
 * records. Own-student and employee data stays in the self portal.
 */
class ParentController extends Controller
{
    public function __construct(private SelfServiceService $selfService) {}

    public function dashboard(Request $request): View
    {
        $user = $request->user();

        return view('parent.dashboard', [
            'user' => $user->loadMissing('profile'),
            'children' => $this->selfService->childSummaries($user),
            'notices' => $this->selfService->notices($user, 6),
            'unreadNotices' => $this->selfService->noticesQuery($user)->whereNull('notice_recipients.read_at')->count(),
        ]);
    }

    public function children(Request $request): View
    {
        return view('parent.children.index', [
            'user' => $request->user()->loadMissing('profile'),
            'children' => $this->selfService->childSummaries($request->user()),
        ]);
    }

    /** Full academics card for one child — 404 unless a verified guardian link exists. */
    public function show(Request $request, Student $student): View
    {
        $card = $this->selfService->childCard($request->user(), $student);
        abort_unless($card !== null, 404);

        return view('parent.children.show', [
            'user' => $request->user()->loadMissing('profile'),
            'card' => $card,
        ]);
    }

    public function fees(Request $request): View
    {
        return view('parent.fees.index', [
            'user' => $request->user()->loadMissing('profile'),
            'data' => $this->selfService->feesData($request->user()),
        ]);
    }

    public function notices(Request $request): View
    {
        return view('parent.notices.index', [
            'user' => $request->user()->loadMissing('profile'),
            'notices' => $this->selfService->noticesQuery($request->user())->paginate(15),
        ]);
    }

    /** Mark all of the user's notice recipients as read. */
    public function markNoticesRead(Request $request): RedirectResponse
    {
        NoticeRecipient::query()
            ->where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return redirect()->back()->with('status', __('portal.self.notices_marked_read'));
    }
}
