<?php

namespace App\Http\Controllers\StaffPortal;

use App\Http\Controllers\Controller;
use App\Models\NoticeRecipient;
use App\Services\SelfServiceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Staff portal — employee profile, leave, payslips, documents and
 * notices for non-teaching staff. Scope is the user's own employee
 * record.
 */
class StaffController extends Controller
{
    public function __construct(private SelfServiceService $selfService) {}

    public function dashboard(Request $request): View
    {
        $user = $request->user();
        $data = $this->selfService->data($user);

        return view('portal.employee-dashboard', [
            'user' => $user->loadMissing('profile'),
            'data' => $data,
            'portalKey' => 'staff',
            'unreadNotices' => $this->selfService->noticesQuery($user)->whereNull('notice_recipients.read_at')->count(),
        ]);
    }

    public function notices(Request $request): View
    {
        return view('portal.notices.index', [
            'user' => $request->user()->loadMissing('profile'),
            'notices' => $this->selfService->noticesQuery($request->user())->paginate(15),
            'portalKey' => 'staff',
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
