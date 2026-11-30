<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendSmsJob;
use App\Models\Campus;
use App\Models\SmsCampaign;
use App\Models\SmsLog;
use App\Models\Student;
use App\Models\User;
use App\Services\Sms\SmsFactory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SmsCampaignController extends Controller
{
    public function index(): View
    {
        return view('admin.sms.campaigns', [
            'campaigns' => SmsCampaign::with('creator:id,name_en')
                ->when(request('status'), fn ($q, $s) => $q->where('status', $s))
                ->latest()->paginate(20)->withQueryString(),
            'campuses' => Campus::where('institution_id', request()->user()->institution_id)
                ->where('status', 'active')->orderBy('code')->get(['id', 'code', 'name_en']),
            'audiences' => ['all' => 'All users', 'students' => 'Students', 'staff_guardians' => 'Staff & guardians'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:1000'],
            'audience' => ['required', 'in:all,students,staff_guardians'],
            'campus_id' => ['nullable', 'string', 'exists:campuses,id'],
            'purpose' => ['nullable', 'in:transactional,promotional'],
        ]);

        $user = $request->user();

        $campaign = DB::transaction(function () use ($data, $user) {
            $campaign = SmsCampaign::create([
                'institution_id' => $user->institution_id,
                'campus_id' => $data['campus_id'] ?? null,
                'created_by' => $user->id,
                'name' => $data['name'],
                'body' => $data['body'],
                'audience' => $data['audience'],
                'purpose' => $data['purpose'] ?? 'promotional',
                'status' => 'sending',
            ]);

            $recipients = $this->resolveRecipients($user->institution_id, $data);

            foreach ($recipients->chunk(200) as $chunk) {
                $logs = [];
                foreach ($chunk as $recipient) {
                    $logs[] = [
                        'id' => (string) \Illuminate\Support\Str::ulid(),
                        'institution_id' => $user->institution_id,
                        'user_id' => $recipient->id,
                        'recipient' => $recipient->phone,
                        'body' => $data['body'],
                        'provider' => config('sms.default'),
                        'purpose' => $data['purpose'] ?? 'promotional',
                        'sms_campaign_id' => $campaign->id,
                        'status' => 'queued',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
                SmsLog::insert($logs);
                foreach (SmsLog::where('sms_campaign_id', $campaign->id)
                    ->whereIn('recipient', $chunk->pluck('phone'))->where('status', 'queued')->get() as $log) {
                    SendSmsJob::dispatch($log);
                }
            }

            $campaign->update([
                'recipient_count' => $recipients->count(),
                'status' => 'sent',
            ]);

            return $campaign;
        });

        return redirect()->route('admin.sms.campaigns.index')
            ->with('status', __('portal.sms.campaign_queued', ['count' => $campaign->recipient_count]));
    }

    /** Users with a phone number, filtered by audience + optional campus. */
    private function resolveRecipients(string $institutionId, array $data)
    {
        $studentUserIds = Student::where('institution_id', $institutionId)
            ->whereNotNull('user_id')->pluck('user_id');

        return User::where('institution_id', $institutionId)
            ->where('status', 'active')
            ->whereNotNull('phone')->where('phone', '!=', '')
            ->when($data['audience'] === 'students', fn ($q) => $q->whereIn('id', $studentUserIds))
            ->when($data['audience'] === 'staff_guardians', fn ($q) => $q->whereNotIn('id', $studentUserIds))
            ->when($data['campus_id'] ?? null, function ($q, $campusId) {
                // Restrict to users linked to students enrolled on that campus.
                $ids = Student::whereHas('enrollments', fn ($e) => $e->where('campus_id', $campusId))
                    ->whereNotNull('user_id')->pluck('user_id');
                $q->whereIn('id', $ids->isEmpty() ? ['__none__'] : $ids);
            })
            ->get(['id', 'phone']);
    }
}
