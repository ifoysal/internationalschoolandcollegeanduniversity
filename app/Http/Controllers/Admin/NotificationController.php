<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NotificationLog;
use App\Models\NotificationTemplate;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(): View
    {
        $user = request()->user();

        return view('admin.notifications.index', [
            'templates' => NotificationTemplate::where(fn ($q) => $q->whereNull('institution_id')->orWhere('institution_id', $user->institution_id))
                ->orderBy('key')->orderBy('channel')->get(),
            'logs' => NotificationLog::with('user:id,name_en')
                ->where('institution_id', $user->institution_id)
                ->when(request('channel'), fn ($q, $v) => $q->where('channel', $v))
                ->when(request('status'), fn ($q, $v) => $q->where('status', $v))
                ->latest()->paginate(30)->withQueryString(),
        ]);
    }

    public function storeTemplate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'key' => ['required', 'string', 'max:60', 'alpha_dash'],
            'channel' => ['required', Rule::in(['in_app', 'email', 'sms'])],
            'locale' => ['required', Rule::in(['en', 'bn'])],
            'subject' => ['nullable', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:10000'],
        ]);

        $template = NotificationTemplate::updateOrCreate(
            [
                'institution_id' => $request->user()->institution_id,
                'key' => $data['key'],
                'channel' => $data['channel'],
                'locale' => $data['locale'],
            ],
            ['subject' => $data['subject'] ?? null, 'body' => $data['body'], 'status' => 'active']
        );

        Audit::record('notification_template.save', $template, null, $template->only(['key', 'channel', 'locale']), null);

        return redirect()->route('admin.notifications.index')->with('status', 'Template saved.');
    }
}
