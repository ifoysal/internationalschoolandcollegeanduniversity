<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdmissionApplicationRequest;
use App\Http\Requests\Admin\AdmissionReviewRequest;
use App\Models\AdmissionApplication;
use App\Models\AdmissionCircular;
use App\Models\AdmissionSession;
use App\Models\AdmissionReview;
use App\Models\Campus;
use App\Services\CampusScopeService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdmissionApplicationController extends Controller
{
    public function __construct(private CampusScopeService $scope) {}

    public function index(): View
    {
        $user = request()->user();
        $campusIds = $this->scopedCampuses($user)->pluck('id');

        $applications = AdmissionApplication::whereHas('session', fn ($q) => $q->whereIn('campus_id', $campusIds))
            ->with(['session.campus', 'circular.program'])
            ->when(request('session_id'), fn ($q, $v) => $q->where('session_id', $v))
            ->when(request('status'), fn ($q, $v) => $q->where('status', $v))
            ->when(request('q'), fn ($q, $v) => $q->where(fn ($w) => $w
                ->where('applicant_name', 'like', "%{$v}%")
                ->orWhere('guardian_phone', 'like', "%{$v}%")
                ->orWhere('reference', 'like', "%{$v}%")))
            ->orderByDesc('created_at')
            ->paginate(25)
            ->withQueryString();

        return view('admin.admission-applications.index', [
            'applications' => $applications,
            'statuses' => AdmissionApplication::STATUSES,
            'sessions' => $this->sessions($campusIds),
            'openCirculars' => \App\Models\AdmissionCircular::where('status', 'open')
                ->whereHas('session', fn ($q) => $q->whereIn('campus_id', $campusIds))
                ->with(['session', 'program'])
                ->get(),
        ]);
    }

    public function store(AdmissionApplicationRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $circular = AdmissionCircular::with('session.campus')->findOrFail($data['circular_id']);
        $session = $circular->session;
        $this->assertCampusAllowed($session->campus_id);
        abort_unless($circular->status === 'open', 422, 'Circular is not open for applications.');

        $application = AdmissionApplication::create([
            'reference' => (string) Str::ulid(),
            'session_id' => $session->id,
            'circular_id' => $circular->id,
            'applicant_name' => $data['applicant_name'],
            'applicant_dob' => $data['applicant_dob'] ?? null,
            'guardian_name' => $data['guardian_name'] ?? null,
            'guardian_phone' => $data['guardian_phone'],
            'status' => 'submitted',
        ]);

        Audit::record('admission_application.create', $application, null, $application->only(['reference', 'session_id', 'circular_id', 'applicant_name', 'status']), $session->campus_id);

        return redirect()->route('admin.admission-applications.show', $application)->with('status', 'Application recorded.');
    }

    public function show(AdmissionApplication $admissionApplication): View
    {
        $this->assertCampusAllowed($admissionApplication->session->campus_id);

        $admissionApplication->load([
            'session.campus', 'session.academicYear', 'session.testSchedules',
            'circular.program', 'circular.class',
            'student', 'documents', 'reviews.reviewer',
            'testResults.schedule', 'interviews', 'offers', 'waitlistEntries',
        ]);

        return view('admin.admission-applications.show', [
            'application' => $admissionApplication,
            'statuses' => AdmissionApplication::STATUSES,
        ]);
    }

    public function updateStatus(\Illuminate\Http\Request $request, AdmissionApplication $admissionApplication): RedirectResponse
    {
        $this->assertCampusAllowed($admissionApplication->session->campus_id);

        $data = $request->validate([
            'status' => ['required', \Illuminate\Validation\Rule::in(AdmissionApplication::STATUSES)],
        ]);

        $admissionApplication->update(['status' => $data['status']]);

        Audit::record('admission_application.status', $admissionApplication, null, ['status' => $admissionApplication->status], $admissionApplication->session->campus_id);

        return back()->with('status', 'Status updated.');
    }

    public function storeReview(AdmissionReviewRequest $request, AdmissionApplication $admissionApplication): RedirectResponse
    {
        $this->assertCampusAllowed($admissionApplication->session->campus_id);

        $review = $admissionApplication->reviews()->create([
            'reviewer_id' => $request->user()->id,
            'decision' => $request->input('decision'),
            'note' => $request->input('note'),
            'reviewed_at' => now(),
        ]);

        Audit::record('admission_review.create', $review, null, $review->only(['application_id', 'decision']), $admissionApplication->session->campus_id);

        return back()->with('status', 'Review recorded.');
    }

    public function storeTestResult(\Illuminate\Http\Request $request, AdmissionApplication $admissionApplication): RedirectResponse
    {
        $campusId = $this->assertAppCampus($admissionApplication);

        $data = $request->validate([
            'schedule_id' => ['required', \Illuminate\Validation\Rule::exists('admission_test_schedules', 'id')->where('session_id', $admissionApplication->session_id)],
            'marks' => ['nullable', 'numeric', 'min:0'],
            'result' => ['nullable', \Illuminate\Validation\Rule::in(['pass', 'fail', 'absent'])],
        ]);

        $result = $admissionApplication->testResults()->updateOrCreate(
            ['schedule_id' => $data['schedule_id']],
            ['marks' => $data['marks'] ?? null, 'result' => $data['result'] ?? null],
        );

        Audit::record('admission_test_result.save', $result, null, $result->only(['schedule_id', 'marks', 'result']), $campusId);

        return back()->with('status', 'Test result saved.');
    }

    public function storeInterview(\Illuminate\Http\Request $request, AdmissionApplication $admissionApplication): RedirectResponse
    {
        $campusId = $this->assertAppCampus($admissionApplication);

        $data = $request->validate([
            'panel' => ['nullable', 'string', 'max:191'],
            'score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string'],
        ]);

        $interview = $admissionApplication->interviews()->create($data + ['interviewed_at' => now()]);

        Audit::record('admission_interview.create', $interview, null, $interview->only(['panel', 'score']), $campusId);

        return back()->with('status', 'Interview recorded.');
    }

    public function storeOffer(\Illuminate\Http\Request $request, AdmissionApplication $admissionApplication): RedirectResponse
    {
        $campusId = $this->assertAppCampus($admissionApplication);

        $data = $request->validate([
            'expires_at' => ['nullable', 'date'],
        ]);

        $offer = $admissionApplication->offers()->create([
            'status' => 'sent',
            'expires_at' => $data['expires_at'] ?? null,
        ]);
        $admissionApplication->update(['status' => 'offered']);

        Audit::record('admission_offer.create', $offer, null, $offer->only(['application_id', 'status', 'expires_at']), $campusId);

        return back()->with('status', 'Offer recorded.');
    }

    public function respondOffer(\Illuminate\Http\Request $request, AdmissionApplication $admissionApplication, \App\Models\AdmissionOffer $offer): RedirectResponse
    {
        abort_unless($offer->application_id === $admissionApplication->id, 404);
        $campusId = $this->assertAppCampus($admissionApplication);

        $data = $request->validate([
            'response' => ['required', \Illuminate\Validation\Rule::in(['accepted', 'declined'])],
        ]);

        $offer->update(['status' => $data['response'], 'responded_at' => now()]);
        $admissionApplication->update(['status' => $data['response'] === 'accepted' ? 'approved' : 'rejected']);

        Audit::record('admission_offer.respond', $offer, null, ['response' => $data['response']], $campusId);

        return back()->with('status', 'Offer response recorded.');
    }

    public function storeWaitlist(\Illuminate\Http\Request $request, AdmissionApplication $admissionApplication): RedirectResponse
    {
        $campusId = $this->assertAppCampus($admissionApplication);

        $data = $request->validate([
            'position' => ['nullable', 'integer', 'min:1'],
        ]);

        $entry = $admissionApplication->waitlistEntries()->create([
            'position' => $data['position'] ?? null,
            'status' => 'waiting',
        ]);
        $admissionApplication->update(['status' => 'waitlisted']);

        Audit::record('admission_waitlist.create', $entry, null, $entry->only(['application_id', 'position', 'status']), $campusId);

        return back()->with('status', 'Added to waitlist.');
    }

    public function convertToStudent(\Illuminate\Http\Request $request, AdmissionApplication $admissionApplication): RedirectResponse
    {
        $campusId = $this->assertAppCampus($admissionApplication);
        abort_if($admissionApplication->student_id, 422, 'Application already converted.');

        $data = $request->validate([
            'student_no' => ['required', 'string', 'max:40', \Illuminate\Validation\Rule::unique('students', 'student_no')->where('institution_id', $request->user()->institution_id)],
            'admitted_on' => ['nullable', 'date'],
            'guardian_relation' => ['nullable', \Illuminate\Validation\Rule::in(['father', 'mother', 'guardian'])],
        ]);

        $student = \Illuminate\Support\Facades\DB::transaction(function () use ($request, $admissionApplication, $data) {
            $student = \App\Models\Student::create([
                'institution_id' => $request->user()->institution_id,
                'student_no' => $data['student_no'],
                'status' => 'active',
                'admitted_on' => $data['admitted_on'] ?? now()->toDateString(),
            ]);
            $student->profile()->create([
                'name_en' => $admissionApplication->applicant_name,
                'dob' => $admissionApplication->applicant_dob,
            ]);
            $student->statusHistories()->create([
                'from_status' => null,
                'to_status' => 'active',
                'reason' => 'Converted from admission application '.$admissionApplication->reference,
                'actor_id' => $request->user()->id,
                'changed_at' => now(),
            ]);

            if ($admissionApplication->guardian_name || $admissionApplication->guardian_phone) {
                $guardian = \App\Models\Guardian::firstOrCreate(
                    ['phone' => $admissionApplication->guardian_phone],
                    ['name' => $admissionApplication->guardian_name ?? $admissionApplication->guardian_phone],
                );
                $student->guardianLinks()->create([
                    'guardian_id' => $guardian->id,
                    'relation' => $data['guardian_relation'] ?? 'guardian',
                    'is_primary' => true,
                    'can_pay' => true,
                ]);
            }

            return $student;
        });

        $admissionApplication->update(['student_id' => $student->id, 'status' => 'enrolled']);

        Audit::record('admission_application.convert', $admissionApplication, null, ['student_id' => $student->id, 'student_no' => $student->student_no], $campusId);

        return redirect()->route('admin.students.show', $student)->with('status', 'Student created from application.');
    }

    private function assertAppCampus(AdmissionApplication $application): string
    {
        $campusId = $application->session->campus_id;
        $this->assertCampusAllowed($campusId);

        return $campusId;
    }

    private function sessions($campusIds)
    {
        return \App\Models\AdmissionSession::whereIn('campus_id', $campusIds)
            ->orderByDesc('created_at')
            ->get(['id', 'name']);
    }

    private function scopedCampuses($user)
    {
        return $this->scope->applyTo(Campus::query(), $user, $user->institution_id);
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
