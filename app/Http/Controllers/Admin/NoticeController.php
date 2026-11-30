<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campus;
use App\Models\Employee;
use App\Models\Guardian;
use App\Models\Notice;
use App\Models\NoticeRecipient;
use App\Models\Student;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class NoticeController extends Controller
{
    public function index(): View
    {
        $user = request()->user();

        return view('admin.notices.index', [
            'notices' => Notice::with(['campus:id,name_en', 'creator:id,name_en'])
                ->withCount('recipients')
                ->when(request('status'), fn ($q, $v) => $q->where('status', $v))
                ->when(request('audience'), fn ($q, $v) => $q->where('audience', $v))
                ->latest()->paginate(25)->withQueryString(),
            'campuses' => Campus::where('institution_id', $user->institution_id)->orderBy('code')->get(['id', 'code', 'name_en']),
        ]);
    }

    public function create(): View
    {
        return view('admin.notices.form', [
            'notice' => new Notice,
            'campuses' => Campus::where('institution_id', request()->user()->institution_id)->orderBy('code')->get(['id', 'code', 'name_en']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $notice = Notice::create($data + [
            'institution_id' => $request->user()->institution_id,
            'status' => 'draft',
            'created_by' => $request->user()->id,
        ]);

        Audit::record('notice.create', $notice, null, $notice->only(['title', 'audience', 'campus_id']), $notice->campus_id);

        return redirect()->route('admin.notices.index')->with('status', 'Notice saved as draft.');
    }

    public function edit(Notice $notice): View
    {
        abort_unless($notice->status === 'draft', 422, 'Only draft notices can be edited.');

        return view('admin.notices.form', [
            'notice' => $notice,
            'campuses' => Campus::where('institution_id', request()->user()->institution_id)->orderBy('code')->get(['id', 'code', 'name_en']),
        ]);
    }

    public function update(Request $request, Notice $notice): RedirectResponse
    {
        abort_unless($notice->status === 'draft', 422, 'Only draft notices can be edited.');
        $old = $notice->only(['title', 'audience', 'campus_id', 'body']);
        $notice->update($this->validated($request));

        Audit::record('notice.update', $notice, $old, $notice->only(array_keys($old)), $notice->campus_id);

        return redirect()->route('admin.notices.index')->with('status', 'Notice updated.');
    }

    public function publish(Notice $notice): RedirectResponse
    {
        abort_unless($notice->status === 'draft', 422, 'Notice already published.');
        $user = request()->user();

        DB::transaction(function () use ($notice, $user) {
            $notice->update(['status' => 'published', 'published_at' => now()]);

            $userIds = $this->audienceUserIds($notice, $user->institution_id);
            $now = now();
            foreach (array_chunk($userIds, 500) as $chunk) {
                NoticeRecipient::insert(array_map(
                    fn ($uid) => ['id' => (string) \Illuminate\Support\Str::ulid(), 'notice_id' => $notice->id, 'user_id' => $uid, 'created_at' => $now, 'updated_at' => $now],
                    $chunk
                ));
            }
        });

        Audit::record('notice.publish', $notice, ['status' => 'draft'], ['status' => 'published'], $notice->campus_id);

        return redirect()->route('admin.notices.index')->with('status', 'Notice published to '.count($this->audienceUserIds($notice, $user->institution_id)).' users.');
    }

    public function archive(Notice $notice): RedirectResponse
    {
        abort_unless($notice->status === 'published', 422, 'Only published notices can be archived.');
        $notice->update(['status' => 'archived']);

        Audit::record('notice.archive', $notice, ['status' => 'published'], ['status' => 'archived'], $notice->campus_id);

        return redirect()->route('admin.notices.index')->with('status', 'Notice archived.');
    }

    public function destroy(Notice $notice): RedirectResponse
    {
        abort_unless($notice->status === 'draft', 422, 'Only draft notices can be deleted.');
        $notice->delete();

        Audit::record('notice.delete', $notice, $notice->only(['title']), null, $notice->campus_id);

        return redirect()->route('admin.notices.index')->with('status', 'Notice deleted.');
    }

    private function audienceUserIds(Notice $notice, string $institutionId): array
    {
        $campusIds = $notice->campus_id ? [$notice->campus_id] : null;

        return match ($notice->audience) {
            'students' => Student::where('institution_id', $institutionId)->whereNotNull('user_id')->pluck('user_id')->all(),
            'staff' => Employee::whereHas('user', fn ($q) => $q->where('institution_id', $institutionId))
                ->when($campusIds, fn ($q) => $q->whereIn('campus_id', $campusIds))
                ->whereNotNull('user_id')->pluck('user_id')->all(),
            'guardians' => Guardian::whereHas('user', fn ($q) => $q->where('institution_id', $institutionId))
                ->when($campusIds, fn ($q) => $q->whereHas('students', fn ($s) => $s->whereHas('enrollments', fn ($e) => $e->whereIn('campus_id', $campusIds))))
                ->whereNotNull('user_id')->pluck('user_id')->all(),
            default => User::where('institution_id', $institutionId)->pluck('id')->all(),
        };
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'campus_id' => ['nullable', 'string', 'exists:campuses,id'],
            'title' => ['required', 'string', 'max:200'],
            'title_bn' => ['nullable', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:10000'],
            'body_bn' => ['nullable', 'string', 'max:10000'],
            'audience' => ['required', Rule::in(['all', 'students', 'guardians', 'staff'])],
        ]);
    }
}
