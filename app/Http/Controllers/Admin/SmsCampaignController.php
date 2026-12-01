<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campus;
use App\Models\SmsCampaign;
use App\Models\SmsLog;
use App\Models\SmsTemplate;
use App\Services\Sms\SmsCampaignService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SmsCampaignController extends Controller
{
    public function __construct(private SmsCampaignService $campaigns) {}

    public function index(): View
    {
        return view('admin.sms.campaigns', [
            'campaigns' => SmsCampaign::with('creator:id,name_en', 'template:id,name')
                ->when(request('status'), fn ($q, $s) => $q->where('status', $s))
                ->latest()->paginate(20)->withQueryString(),
            'campuses' => Campus::where('institution_id', request()->user()->institution_id)
                ->where('status', 'active')->orderBy('code')->get(['id', 'code', 'name_en']),
            'templates' => SmsTemplate::where('institution_id', request()->user()->institution_id)
                ->where('is_active', true)->orderBy('name')->get(['id', 'name', 'body', 'purpose']),
            'audiences' => [
                'all' => __('portal.sms.audience_all'),
                'students' => __('portal.sms.audience_students'),
                'staff_guardians' => __('portal.sms.audience_staff_guardians'),
            ],
            'statuses' => ['scheduled', 'sending', 'sent', 'partial', 'failed', 'cancelled'],
        ]);
    }

    /** Live recipient count for the campaign form (AJAX). */
    public function preview(Request $request): JsonResponse
    {
        $data = $request->validate([
            'audience' => ['required', 'in:all,students,staff_guardians'],
            'campus_id' => ['nullable', 'string', 'exists:campuses,id'],
        ]);

        // Campus must belong to the actor's institution (global scope covers
        // the exists rule; re-check explicitly for defence in depth).
        if (! empty($data['campus_id'])) {
            $campus = Campus::find($data['campus_id']);
            abort_unless($campus && $campus->institution_id === $request->user()->institution_id, 404);
        }

        return response()->json([
            'count' => $this->campaigns->previewCount($request->user()->institution_id, $data),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:1000'],
            'audience' => ['required', 'in:all,students,staff_guardians'],
            'campus_id' => ['nullable', 'string', 'exists:campuses,id'],
            'template_id' => ['nullable', 'string', 'exists:sms_templates,id'],
            'sender_id' => ['nullable', 'string', 'max:20', 'regex:/^[A-Za-z0-9]{2,11}$/'],
            'purpose' => ['nullable', 'in:transactional,promotional'],
            'scheduled_at' => ['nullable', 'date', 'after:now'],
        ]);

        // Template + campus must belong to the actor's institution.
        if (! empty($data['template_id'])) {
            $tpl = SmsTemplate::find($data['template_id']);
            abort_unless($tpl && $tpl->institution_id === $request->user()->institution_id, 404);
        }
        if (! empty($data['campus_id'])) {
            $campus = Campus::find($data['campus_id']);
            abort_unless($campus && $campus->institution_id === $request->user()->institution_id, 404);
        }

        try {
            $campaign = $this->campaigns->create($data, $request->user());
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $msg = $campaign->status === 'scheduled'
            ? __('portal.sms.campaign_scheduled', ['count' => $campaign->recipient_count, 'when' => $campaign->scheduled_at->format('d M Y H:i')])
            : __('portal.sms.campaign_queued', ['count' => $campaign->recipient_count]);

        return redirect()->route('admin.sms.campaigns.show', $campaign)->with('status', $msg);
    }

    public function show(SmsCampaign $campaign): View
    {
        $this->authorizeCampaign($campaign);

        $logs = SmsLog::where('sms_campaign_id', $campaign->id)
            ->when(request('status'), fn ($q, $s) => $q->where('status', $s))
            ->when(request('q'), fn ($q, $search) => $q->where('recipient', 'like', '%'.$search.'%'))
            ->latest()->paginate(30)->withQueryString();

        return view('admin.sms.campaign-show', [
            'campaign' => $campaign->load('creator:id,name_en', 'template:id,name'),
            'logs' => $logs,
            'statuses' => ['queued', 'sent', 'delivered', 'failed', 'cancelled'],
        ]);
    }

    public function retry(SmsCampaign $campaign): RedirectResponse
    {
        $this->authorizeCampaign($campaign);
        abort_unless(in_array($campaign->status, ['partial', 'failed', 'sent'], true), 422);

        $count = $this->campaigns->retryFailed($campaign);

        return back()->with('status', __('portal.sms.retry_queued', ['count' => $count]));
    }

    public function cancel(SmsCampaign $campaign): RedirectResponse
    {
        $this->authorizeCampaign($campaign);
        abort_unless(in_array($campaign->status, ['scheduled', 'sending'], true), 422);

        $this->campaigns->cancel($campaign);

        return back()->with('status', __('portal.sms.campaign_cancelled'));
    }

    /** Institution scope: global scope covers queries; bound models need the explicit check. */
    private function authorizeCampaign(SmsCampaign $campaign): void
    {
        abort_unless($campaign->institution_id === request()->user()->institution_id, 404);
    }
}
