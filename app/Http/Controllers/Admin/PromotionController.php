<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\EnrollmentPromotion;
use App\Models\EnrollmentStatusHistory;
use App\Models\PromotionPolicy;
use App\Models\Section;
use App\Models\StudentEnrollment;
use App\Services\CampusScopeService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Year-end promotion: move every active enrollment in a source
 * section/year into a target section for the next academic year.
 * Creates a new enrollment per student, closes the old one, and links
 * them via enrollment_promotions.
 */
class PromotionController extends Controller
{
    public function __construct(private CampusScopeService $scope) {}

    public function index(Request $request): View
    {
        $user = request()->user();
        $campusIds = $this->scope->campusIdsFor($user);

        return view('admin.promotions.index', [
            'years' => AcademicYear::where('institution_id', $user->institution_id)->orderByDesc('starts_on')->get(['id', 'name', 'starts_on', 'ends_on']),
            'sections' => Section::with('class:id,name_en,campus_id', 'academicYear:id,name')
                ->whereHas('class', fn ($q) => $campusIds === null ? $q : $q->whereIn('campus_id', $campusIds))
                ->where('status', 'active')
                ->orderBy('name')->get(),
            'policies' => PromotionPolicy::with('program:id,name_en')->get(),
            'recent' => EnrollmentPromotion::with([
                'fromEnrollment.student.profile', 'fromEnrollment.section', 'fromEnrollment.academicYear',
                'toEnrollment.section', 'toEnrollment.academicYear', 'policy', 'approver.profile',
            ])->latest()->limit(30)->get(),
            'preview' => $this->previewCount($request),
        ]);
    }

    public function run(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'from_year_id' => ['required', 'string', 'exists:academic_years,id'],
            'from_section_id' => ['required', 'string', 'exists:sections,id'],
            'to_year_id' => ['required', 'string', 'exists:academic_years,id', 'different:from_year_id'],
            'to_section_id' => ['required', 'string', 'exists:sections,id'],
            'policy_id' => ['nullable', 'string', 'exists:promotion_policies,id'],
        ]);

        [$fromYear, $fromSection, $toYear, $toSection] = $this->resolve($data);
        $this->assertScope($fromSection, $toSection);

        $enrollments = StudentEnrollment::where('academic_year_id', $fromYear->id)
            ->where('section_id', $fromSection->id)
            ->where('status', 'active')
            ->get();

        if ($enrollments->isEmpty()) {
            return back()->with('error', 'No active enrollments in the selected section.');
        }

        $promoted = 0;
        $skipped = 0;

        DB::transaction(function () use ($enrollments, $fromSection, $toSection, $toYear, $data, $request, &$promoted, &$skipped) {
            foreach ($enrollments as $old) {
                $exists = StudentEnrollment::where('student_id', $old->student_id)
                    ->where('academic_year_id', $toYear->id)
                    ->whereNull('deleted_at')
                    ->exists();
                if ($exists) {
                    $skipped++;
                    continue;
                }

                $new = StudentEnrollment::create([
                    'student_id' => $old->student_id,
                    'campus_id' => $toSection->class->campus_id,
                    'academic_year_id' => $toYear->id,
                    'program_id' => $old->program_id,
                    'class_id' => $toSection->class_id,
                    'section_id' => $toSection->id,
                    'roll_no' => null,
                    'curriculum_version_id' => $old->curriculum_version_id,
                    'status' => 'active',
                    'started_on' => $toYear->starts_on,
                ]);

                EnrollmentStatusHistory::create([
                    'enrollment_id' => $new->id, 'from_status' => null, 'to_status' => 'active',
                    'reason' => 'Promoted from '.$fromSection->name, 'actor_id' => $request->user()->id, 'changed_at' => now(),
                ]);

                $old->update(['status' => 'completed', 'ended_on' => $fromYear->ends_on ?? $toYear->starts_on]);
                EnrollmentStatusHistory::create([
                    'enrollment_id' => $old->id, 'from_status' => 'active', 'to_status' => 'completed',
                    'reason' => 'Promoted to '.$toSection->name, 'actor_id' => $request->user()->id, 'changed_at' => now(),
                ]);

                EnrollmentPromotion::create([
                    'from_enrollment_id' => $old->id,
                    'to_enrollment_id' => $new->id,
                    'policy_id' => $data['policy_id'] ?? null,
                    'approved_by' => $request->user()->id,
                ]);

                Audit::record('enrollment.promote', $new, null, [
                    'from_enrollment_id' => $old->id, 'to_enrollment_id' => $new->id,
                ], $new->campus_id);

                $promoted++;
            }
        });

        return redirect()->route('admin.promotions.index')->with('status',
            "Promoted {$promoted} student(s)".($skipped ? ", skipped {$skipped} (already enrolled in target year)" : '').'.');
    }

    private function previewCount(Request $request): ?int
    {
        if (! $request->filled('from_year_id') || ! $request->filled('from_section_id')) {
            return null;
        }

        return StudentEnrollment::where('academic_year_id', $request->input('from_year_id'))
            ->where('section_id', $request->input('from_section_id'))
            ->where('status', 'active')->count();
    }

    private function resolve(array $data): array
    {
        $fromYear = AcademicYear::findOrFail($data['from_year_id']);
        $toYear = AcademicYear::findOrFail($data['to_year_id']);
        $fromSection = Section::with('class')->findOrFail($data['from_section_id']);
        $toSection = Section::with('class')->findOrFail($data['to_section_id']);

        abort_unless($fromSection->academic_year_id === $fromYear->id, 422, 'Source section does not belong to the source year.');
        abort_unless($toSection->academic_year_id === $toYear->id, 422, 'Target section does not belong to the target year.');
        abort_unless($fromYear->institution_id === request()->user()->institution_id
            && $toYear->institution_id === request()->user()->institution_id, 404);

        return [$fromYear, $fromSection, $toYear, $toSection];
    }

    private function assertScope(Section $from, Section $to): void
    {
        $campusIds = $this->scope->campusIdsFor(request()->user());
        if ($campusIds === null) {
            return;
        }
        abort_unless(in_array($from->class->campus_id, $campusIds, true)
            && in_array($to->class->campus_id, $campusIds, true), 403);
    }
}
