<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campus;
use App\Models\DiscountRule;
use App\Models\FeeType;
use App\Models\Scholarship;
use App\Models\ScholarshipApplication;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\StudentScholarship;
use App\Services\CampusScopeService;
use App\Support\Audit;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ScholarshipController extends Controller
{
    public function __construct(private CampusScopeService $scope) {}

    public function index(): View
    {
        $user = request()->user();
        $campusIds = $this->scopedCampusIds($user);

        return view('admin.scholarships.index', [
            'scholarships' => Scholarship::with('campus:id,name_en', 'feeType:id,code,name_en')
                ->when(request('status'), fn ($q, $v) => $q->where('status', $v))
                ->orderByDesc('created_at')->paginate(20)->withQueryString(),
            'applications' => ScholarshipApplication::with(['scholarship.campus:id,name_en', 'student.profile'])
                ->where('status', 'submitted')
                ->latest()->limit(50)->get(),
            'awards' => StudentScholarship::with(['enrollment.student.profile', 'enrollment.campus:id,name_en', 'scholarship:id,name_en'])
                ->latest()->limit(25)->get(),
            'rules' => DiscountRule::orderByDesc('created_at')->get(),
            'campuses' => Campus::whereIn('id', $campusIds)->orderBy('code')->get(['id', 'code', 'name_en']),
            'feeTypes' => FeeType::where('status', 'active')->orderBy('code')->get(['id', 'code', 'name_en']),
            'enrollments' => StudentEnrollment::whereIn('campus_id', $campusIds)->where('status', 'active')
                ->with('student.profile', 'campus:id,name_en')->orderByDesc('started_on')->limit(200)->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        if (! empty($data['campus_id'])) {
            $this->assertCampusAllowed($data['campus_id']);
        }

        $scholarship = Scholarship::create($data);
        Audit::record('scholarship.create', $scholarship, null, $scholarship->only(['name_en', 'criteria']), $data['campus_id'] ?? null);

        return redirect()->route('admin.scholarships.index')->with('status', 'Scholarship created.');
    }

    public function update(Request $request, Scholarship $scholarship): RedirectResponse
    {
        $this->assertScholarshipAccess($scholarship);
        $data = $this->validated($request);
        if (! empty($data['campus_id'])) {
            $this->assertCampusAllowed($data['campus_id']);
        }

        $scholarship->update($data);
        Audit::record('scholarship.update', $scholarship, null, null, $scholarship->campus_id);

        return redirect()->route('admin.scholarships.index')->with('status', 'Scholarship updated.');
    }

    public function destroy(Scholarship $scholarship): RedirectResponse
    {
        $this->assertScholarshipAccess($scholarship);
        abort_if($scholarship->applications()->where('status', 'approved')->exists(), 422, 'Scholarship has approved awards.');

        Audit::record('scholarship.delete', $scholarship, $scholarship->only(['name_en']), null, $scholarship->campus_id);
        $scholarship->delete();

        return redirect()->route('admin.scholarships.index')->with('status', 'Scholarship removed.');
    }

    public function storeApplication(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'scholarship_id' => ['required', 'string', 'exists:scholarships,id'],
            'student_id' => ['required', 'string', 'exists:students,id'],
        ]);

        $scholarship = Scholarship::findOrFail($data['scholarship_id']);
        $this->assertScholarshipAccess($scholarship);
        $student = Student::where('institution_id', $request->user()->institution_id)->findOrFail($data['student_id']);

        $application = ScholarshipApplication::firstOrCreate(
            ['scholarship_id' => $scholarship->id, 'student_id' => $student->id],
            ['status' => 'submitted']
        );

        Audit::record('scholarship_application.create', $application, null, null, $scholarship->campus_id);

        return redirect()->route('admin.scholarships.index')->with('status', 'Application recorded.');
    }

    public function decideApplication(Request $request, ScholarshipApplication $application): RedirectResponse
    {
        $this->assertScholarshipAccess($application->scholarship);
        abort_unless($application->status === 'submitted', 422, 'Application already decided.');

        $data = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($application, $data, $request) {
            $application->update([
                'status' => $data['decision'],
                'reviewed_by' => $request->user()->id,
            ]);

            if ($data['decision'] === 'approved') {
                // Award the student's active enrollment in the scholarship's campus.
                $scholarship = $application->scholarship;
                $enrollment = StudentEnrollment::where('student_id', $application->student_id)
                    ->where('status', 'active')
                    ->when($scholarship->campus_id, fn ($q) => $q->where('campus_id', $scholarship->campus_id))
                    ->latest('started_on')->first();

                if ($enrollment) {
                    StudentScholarship::firstOrCreate(
                        ['enrollment_id' => $enrollment->id, 'scholarship_id' => $scholarship->id],
                        [
                            'amount_poisha' => $scholarship->amount_poisha,
                            'percent_bp' => $scholarship->percent_bp,
                            'effective_from' => now()->toDateString(),
                        ]
                    );
                }
            }
        });

        Audit::record('scholarship_application.'.$data['decision'], $application, ['status' => 'submitted'], ['status' => $data['decision']], $application->scholarship?->campus_id);

        return redirect()->route('admin.scholarships.index')->with('status', 'Application '.$data['decision'].'.');
    }

    public function storeAward(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'enrollment_id' => ['required', 'string'],
            'scholarship_id' => ['required', 'string', 'exists:scholarships,id'],
            'effective_from' => ['required', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
        ]);

        $enrollment = StudentEnrollment::findOrFail($data['enrollment_id']);
        $this->assertCampusAllowed($enrollment->campus_id);
        $scholarship = Scholarship::findOrFail($data['scholarship_id']);
        $this->assertScholarshipAccess($scholarship);

        $award = StudentScholarship::create($data + [
            'amount_poisha' => $scholarship->amount_poisha,
            'percent_bp' => $scholarship->percent_bp,
        ]);

        Audit::record('student_scholarship.create', $award, null, null, $enrollment->campus_id);

        return redirect()->route('admin.scholarships.index')->with('status', 'Scholarship awarded.');
    }

    public function destroyAward(StudentScholarship $studentScholarship): RedirectResponse
    {
        $this->assertCampusAllowed($studentScholarship->enrollment?->campus_id);
        Audit::record('student_scholarship.delete', $studentScholarship, null, null, $studentScholarship->enrollment?->campus_id);
        $studentScholarship->delete();

        return redirect()->route('admin.scholarships.index')->with('status', 'Award removed.');
    }

    // ---------- Discount rules ----------

    public function storeRule(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name_en' => ['required', 'string', 'max:160'],
            'campus_id' => ['nullable', 'string'],
            'criteria' => ['nullable', 'string', 'max:60'],
            'percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        if (! empty($data['campus_id'])) {
            $this->assertCampusAllowed($data['campus_id']);
        }

        DiscountRule::create([
            'name_en' => $data['name_en'],
            'campus_id' => $data['campus_id'] ?? null,
            'criteria' => $data['criteria'] ?? null,
            'percent_bp' => isset($data['percent']) ? (int) round($data['percent'] * 100) : null,
            'amount_poisha' => isset($data['amount']) ? Money::toPoisha($data['amount']) : null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('admin.scholarships.index')->with('status', 'Discount rule created.');
    }

    public function destroyRule(DiscountRule $discountRule): RedirectResponse
    {
        if ($discountRule->campus_id) {
            $this->assertCampusAllowed($discountRule->campus_id);
        }
        $discountRule->delete();

        return redirect()->route('admin.scholarships.index')->with('status', 'Rule removed.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'campus_id' => ['nullable', 'string'],
            'name_en' => ['required', 'string', 'max:160'],
            'name_bn' => ['nullable', 'string', 'max:160'],
            'criteria' => ['required', Rule::in(['merit', 'need', 'sports', 'staff_child', 'other'])],
            'percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'fee_type_id' => ['nullable', 'string', 'exists:fee_types,id'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $data['percent_bp'] = isset($data['percent']) ? (int) round($data['percent'] * 100) : null;
        $data['amount_poisha'] = isset($data['amount']) ? Money::toPoisha($data['amount']) : null;
        unset($data['percent'], $data['amount']);

        return $data;
    }

    private function assertScholarshipAccess(?Scholarship $scholarship): void
    {
        if ($scholarship?->campus_id) {
            $this->assertCampusAllowed($scholarship->campus_id);
        }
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

    private function scopedCampusIds($user)
    {
        return $this->scope->applyTo(Campus::query(), $user, $user->institution_id)->pluck('id');
    }
}
