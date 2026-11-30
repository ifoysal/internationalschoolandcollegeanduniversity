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
            'session.campus', 'session.academicYear',
            'circular.program', 'circular.class',
            'student', 'documents', 'reviews.reviewer',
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
