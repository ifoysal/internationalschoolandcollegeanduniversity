<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicTerm;
use App\Models\Campus;
use App\Models\CourseRegistration;
use App\Models\CurriculumSubject;
use App\Models\StudentEnrollment;
use App\Models\Subject;
use App\Services\CampusScopeService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CourseRegistrationController extends Controller
{
    private const STATUSES = ['registered', 'dropped'];

    public function __construct(private CampusScopeService $scope) {}

    public function index(Request $request): View
    {
        $campusIds = $this->scopedCampuses($request->user())->pluck('id');

        $registrations = CourseRegistration::with([
            'enrollment.student.profile', 'enrollment.campus', 'term.academicYear', 'subject',
        ])
            ->whereHas('enrollment', fn ($q) => $q->whereIn('campus_id', $campusIds))
            ->when($request->term_id, fn ($q, $t) => $q->where('term_id', $t))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->latest()
            ->paginate(30)
            ->withQueryString();

        return view('admin.course-registrations.index', [
            'registrations' => $registrations,
            'terms' => AcademicTerm::whereHas('academicYear', fn ($q) => $q->where('institution_id', $request->user()->institution_id))
                ->with('academicYear')->orderBy('starts_on')->get(),
            'enrollments' => $this->enrollmentOptions($request->user()),
            'statuses' => self::STATUSES,
        ]);
    }

    public function create(Request $request): View
    {
        $enrollment = $this->resolveEnrollment($request);

        return view('admin.course-registrations.create', [
            'enrollment' => $enrollment,
            'enrollments' => $this->enrollmentOptions($request->user()),
            'terms' => $enrollment ? AcademicTerm::where('academic_year_id', $enrollment->academic_year_id)
                ->orderBy('sequence')->get() : collect(),
            'termId' => $request->input('term_id'),
            'subjects' => $enrollment ? $this->curriculumSubjects($enrollment) : collect(),
            'registeredIds' => $enrollment && $request->input('term_id')
                ? CourseRegistration::where('enrollment_id', $enrollment->id)
                    ->where('term_id', $request->input('term_id'))
                    ->where('status', 'registered')->pluck('subject_id')->all()
                : [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'enrollment_id' => ['required', 'string', 'exists:student_enrollments,id'],
            'term_id' => ['required', 'string', 'exists:academic_terms,id'],
            'subject_ids' => ['required', 'array', 'min:1'],
            'subject_ids.*' => ['string', 'distinct'],
        ]);

        $enrollment = StudentEnrollment::with('program')->findOrFail($data['enrollment_id']);
        $this->assertCampusAllowed($enrollment->campus_id);
        abort_unless($enrollment->status === 'active', 422, 'Only active enrollments can register courses.');

        $term = AcademicTerm::findOrFail($data['term_id']);
        abort_unless($term->academic_year_id === $enrollment->academic_year_id, 422, 'Term does not belong to the enrollment academic year.');

        $versionId = $enrollment->curriculum_version_id ?? $enrollment->program?->curriculum_version_id;
        abort_unless($versionId, 422, 'No curriculum version linked to this enrollment.');

        $curriculum = CurriculumSubject::where('curriculum_version_id', $versionId)
            ->whereIn('subject_id', $data['subject_ids'])->get()->keyBy('subject_id');
        abort_if($curriculum->count() !== count(array_unique($data['subject_ids'])), 422, 'One or more subjects are not in this enrollment\'s curriculum.');

        DB::transaction(function () use ($enrollment, $term, $curriculum, $request) {
            foreach ($curriculum as $subjectId => $cs) {
                CourseRegistration::updateOrCreate(
                    ['enrollment_id' => $enrollment->id, 'term_id' => $term->id, 'subject_id' => $subjectId],
                    ['status' => 'registered', 'credits' => $cs->credit_hours]
                );
            }
        });

        Audit::record('course_registration.store', $enrollment, null, [
            'term_id' => $term->id, 'subjects' => count($curriculum),
        ], $enrollment->campus_id);

        return redirect()->route('admin.course-registrations.index', ['term_id' => $term->id])
            ->with('status', count($curriculum).' course(s) registered.');
    }

    public function updateStatus(Request $request, CourseRegistration $courseRegistration): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', \Illuminate\Validation\Rule::in(self::STATUSES)]]);

        $enrollment = $courseRegistration->enrollment;
        abort_unless($enrollment, 404);
        $this->assertCampusAllowed($enrollment->campus_id);

        $old = $courseRegistration->status;
        $courseRegistration->update(['status' => $data['status']]);

        Audit::record('course_registration.status', $courseRegistration, ['status' => $old], ['status' => $data['status']], $enrollment->campus_id);

        return back()->with('status', 'Registration updated.');
    }

    private function resolveEnrollment(Request $request): ?StudentEnrollment
    {
        if (! $request->filled('enrollment_id')) {
            return null;
        }
        $enrollment = StudentEnrollment::with('program')->find($request->input('enrollment_id'));
        if ($enrollment) {
            $this->assertCampusAllowed($enrollment->campus_id);
        }
        return $enrollment;
    }

    private function enrollmentOptions($user)
    {
        $campusIds = $this->scopedCampuses($user)->pluck('id');

        return StudentEnrollment::where('status', 'active')
            ->whereIn('campus_id', $campusIds)
            ->with('student.profile', 'campus')
            ->orderByDesc('started_on')
            ->limit(200)
            ->get()
            ->map(fn ($e) => [
                'id' => $e->id,
                'label' => ($e->student?->profile?->name_en ?? $e->student?->student_no ?? $e->id)
                    .' — '.$e->campus?->name_en,
            ]);
    }

    private function curriculumSubjects(StudentEnrollment $enrollment)
    {
        $versionId = $enrollment->curriculum_version_id ?? $enrollment->program?->curriculum_version_id;
        if (! $versionId) {
            return collect();
        }

        return CurriculumSubject::where('curriculum_version_id', $versionId)
            ->with('subject:id,code,name_en,name_bn,credit_hours')
            ->get()
            ->sortBy(fn ($cs) => $cs->subject?->code)
            ->values();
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
