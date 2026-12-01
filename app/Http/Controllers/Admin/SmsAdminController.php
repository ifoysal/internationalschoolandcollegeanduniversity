<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SmsLog;
use App\Services\Sms\SmsFactory;
use App\Services\Sms\SmsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin: SMS provider status, configuration visibility and log browser.
 * Provider selection itself is config/env-driven (SMS_PROVIDER) so the
 * UI is read-only for credentials — secrets never touch the DB.
 */
class SmsAdminController extends Controller
{
    public function __construct(private SmsService $sms) {}

    public function index(Request $request): View
    {
        return view('admin.sms.index', [
            'providers' => collect(SmsFactory::available())->map(fn ($key) => [
                'key' => $key,
                'label' => SmsFactory::make($key)->label(),
                'configured' => SmsFactory::isConfigured($key),
                'active' => $key === config('sms.default'),
            ]),
            'balance' => rescue(fn () => $this->sms->balance(), null, false),
            'stats' => [
                'today_sent' => SmsLog::where('status', 'sent')->whereDate('sent_at', today())->count(),
                'today_failed' => SmsLog::where('status', 'failed')->whereDate('updated_at', today())->count(),
                'queued' => SmsLog::where('status', 'queued')->count(),
                'campaigns' => \App\Models\SmsCampaign::where('institution_id', $request->user()->institution_id)->count(),
            ],
            'logs' => SmsLog::query()
                ->when(request('status'), fn ($q, $s) => $q->where('status', $s))
                ->when(request('purpose'), fn ($q, $p) => $q->where('purpose', $p))
                ->latest()->paginate(25)->withQueryString(),
        ]);
    }

    public function sendTest(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'to' => ['required', 'string', 'max:20'],
            'message' => ['required', 'string', 'max:1000'],
        ]);

        try {
            $this->sms->queue(
                new \App\Services\Sms\DTO\SmsMessage($data['to'], $data['message']),
                $request->user()->institution_id,
                $request->user()->id,
                'transactional',
            );
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', __('portal.sms.test_queued'));
    }
}
