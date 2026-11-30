<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdmissionCircularRequest;
use App\Http\Requests\Admin\AdmissionSessionRequest;
use App\Models\AcademicYear;
use App\Models\AdmissionCircular;
use App\Models\AdmissionSession;
use App\Models\Campus;
use App\Models\Program;
use App\Services\CampusScopeService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AdmissionSessionController extends Controller
{
    public function __construct(private CampusScopeService $scope) {}

    public function index(): View
    {
        $user = request()->user();
        $campusIds = $this->scopedCampuses($user)->pluck('id');

        $sessions = AdmissionSession::whereIn('campus_id', $campusIds)
            ->with(['academicYear', 'campus', 'circulars', 'applications'])
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('admin.admission-sessions.index', compact('sessions'));
    }

    public function create(): View
    {
        return view('admin.admission-sessions.form', [
            'session' => null,
            'years' => AcademicYear::where('institution_id', request()->user()->institution_id)->orderByDesc('starts_on')->get(),
            'campuses' => $this->campusOptions(),
        ]);
    }

    public function store(AdmissionSessionRequest $request): RedirectResponse
    {
        $this->assertCampusAllowed($request->input('campus_id'));

        $session = AdmissionSession::create($request->validated());

        Audit::record('admission_session.create', $session, null, $session->only(['academic_year_id', 'campus_id', 'name', 'status']), $session->campus_id);

        return redirect()->route('admin.admission-sessions.show', $session)->with('status', 'Admission session created.');
    }

    public function show(AdmissionSession $admissionSession): View
    {
        $this->assertCampusAllowed($admissionSession->campus_id);

        $admissionSession->load(['academicYear', 'campus', 'circulars.program', 'circulars.class', 'circulars.applications', 'testSchedules', 'meritLists']);

        $programs = Program::where('campus_id', $admissionSession->campus_id)
            ->where('status', 'active')
            ->orderBy('code')
            ->get(['id', 'code', 'name_en']);

        return view('admin.admission-sessions.show', [
            'session' => $admissionSession,
            'programs' => $programs,
            'applicationCount' => $admissionSession->applications()->count(),
        ]);
    }

    public function edit(AdmissionSession $admissionSession): View
    {
        $this->assertCampusAllowed($admissionSession->campus_id);

        return view('admin.admission-sessions.form', [
            'session' => $admissionSession,
            'years' => AcademicYear::where('institution_id', request()->user()->institution_id)->orderByDesc('starts_on')->get(),
            'campuses' => $this->campusOptions(),
        ]);
    }

    public function update(AdmissionSessionRequest $request, AdmissionSession $admissionSession): RedirectResponse
    {
        $this->assertCampusAllowed($admissionSession->campus_id);
        $this->assertCampusAllowed($request->input('campus_id'));

        $admissionSession->update($request->validated());

        Audit::record('admission_session.update', $admissionSession, null, $admissionSession->only(['academic_year_id', 'campus_id', 'name', 'status']), $admissionSession->campus_id);

        return redirect()->route('admin.admission-sessions.index')->with('status', 'Admission session updated.');
    }

    public function storeCircular(AdmissionCircularRequest $request, AdmissionSession $admissionSession): RedirectResponse
    {
        $this->assertCampusAllowed($admissionSession->campus_id);

        $circular = $admissionSession->circulars()->create($request->validated());

        Audit::record('admission_circular.create', $circular, null, $circular->only(['session_id', 'program_id', 'class_id', 'seats', 'status']), $admissionSession->campus_id);

        return back()->with('status', 'Circular added.');
    }

    public function updateCircularStatus(\Illuminate\Http\Request $request, AdmissionSession $admissionSession, AdmissionCircular $circular): RedirectResponse
    {
        abort_unless($circular->session_id === $admissionSession->id, 404);
        $this->assertCampusAllowed($admissionSession->campus_id);

        $data = $request->validate([
            'status' => ['required', \Illuminate\Validation\Rule::in(['open', 'closed', 'suspended'])],
        ]);

        $circular->update(['status' => $data['status']]);

        Audit::record('admission_circular.status', $circular, null, ['status' => $circular->status], $admissionSession->campus_id);

        return back()->with('status', 'Circular status updated.');
    }

    public function storeTestSchedule(\Illuminate\Http\Request $request, AdmissionSession $admissionSession): RedirectResponse
    {
        $this->assertCampusAllowed($admissionSession->campus_id);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'test_date' => ['required', 'date'],
            'starts_at' => ['nullable', 'date_format:H:i'],
            'max_marks' => ['required', 'integer', 'min:1', 'max:10000'],
        ]);

        $schedule = $admissionSession->testSchedules()->create($data);

        Audit::record('admission_test_schedule.create', $schedule, null, $schedule->only(['session_id', 'name', 'test_date', 'max_marks']), $admissionSession->campus_id);

        return back()->with('status', 'Test scheduled.');
    }

    public function storeMeritList(\Illuminate\Http\Request $request, AdmissionSession $admissionSession): RedirectResponse
    {
        $this->assertCampusAllowed($admissionSession->campus_id);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'circular_id' => ['nullable', \Illuminate\Validation\Rule::exists('admission_circulars', 'id')->where('session_id', $admissionSession->id)],
        ]);

        $list = $admissionSession->meritLists()->create($data + ['status' => 'draft']);

        Audit::record('admission_merit_list.create', $list, null, $list->only(['session_id', 'circular_id', 'name']), $admissionSession->campus_id);

        return back()->with('status', 'Merit list created.');
    }

    public function generateMeritList(AdmissionSession $admissionSession, \App\Models\AdmissionMeritList $meritList): RedirectResponse
    {
        abort_unless($meritList->session_id === $admissionSession->id, 404);
        $this->assertCampusAllowed($admissionSession->campus_id);

        // Rank by total test marks + interview scores; skip rejected/withdrawn.
        $applications = \App\Models\AdmissionApplication::where('session_id', $admissionSession->id)
            ->when($meritList->circular_id, fn ($q) => $q->where('circular_id', $meritList->circular_id))
            ->whereNotIn('status', ['rejected', 'withdrawn'])
            ->with(['testResults', 'interviews'])
            ->get()
            ->map(fn ($a) => [
                'application' => $a,
                'score' => (float) $a->testResults->sum('marks') + (float) $a->interviews->sum('score'),
            ])
            ->sortByDesc('score')
            ->values();

        \Illuminate\Support\Facades\DB::transaction(function () use ($meritList, $applications) {
            $meritList->items()->delete();
            foreach ($applications as $i => $row) {
                $meritList->items()->create([
                    'application_id' => $row['application']->id,
                    'rank' => $i + 1,
                ]);
            }
            $meritList->update(['status' => 'published']);
        });

        Audit::record('admission_merit_list.generate', $meritList, null, ['items' => $applications->count()], $admissionSession->campus_id);

        return redirect()->route('admin.admission-sessions.merit-lists.show', [$admissionSession, $meritList])
            ->with('status', 'Merit list generated with '.$applications->count().' entries.');
    }

    public function showMeritList(AdmissionSession $admissionSession, \App\Models\AdmissionMeritList $meritList): View
    {
        abort_unless($meritList->session_id === $admissionSession->id, 404);
        $this->assertCampusAllowed($admissionSession->campus_id);

        $meritList->load(['circular.program', 'items.application.circular.program', 'items.application.testResults', 'items.application.interviews']);

        return view('admin.admission-sessions.merit-list', [
            'session' => $admissionSession,
            'list' => $meritList,
        ]);
    }

    private function scopedCampuses($user)
    {
        return $this->scope->applyTo(Campus::query(), $user, $user->institution_id);
    }

    private function campusOptions()
    {
        return $this->scopedCampuses(request()->user())->orderBy('code')->get(['id', 'code', 'name_en']);
    }

    private function assertCampusAllowed(string $campusId): void
    {
        $user = request()->user();
        abort_unless(
            $this->scope->canAccess($user, $campusId)
                && Campus::whereKey($campusId)->where('institution_id', $user->institution_id)->exists(),
            403
        );
    }
}
