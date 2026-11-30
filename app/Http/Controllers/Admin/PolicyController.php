<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AcademicPolicyRequest;
use App\Models\Campus;
use App\Models\GraduationPolicy;
use App\Models\Program;
use App\Models\PromotionPolicy;
use App\Services\CampusScopeService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PolicyController extends Controller
{
    public function __construct(private CampusScopeService $scope) {}

    public function index(): View
    {
        $campusIds = $this->scopedCampuses(request()->user())->pluck('id');

        $programs = Program::whereIn('campus_id', $campusIds)
            ->with(['campus', 'promotionPolicies', 'graduationPolicies'])
            ->orderBy('code')
            ->paginate(20);

        return view('admin.policies.index', compact('programs'));
    }

    public function create(string $kind): View
    {
        abort_unless(in_array($kind, ['promotion', 'graduation'], true), 404);

        return view('admin.policies.form', [
            'kind' => $kind,
            'programs' => $this->programOptions(),
        ]);
    }

    public function store(string $kind, AcademicPolicyRequest $request): RedirectResponse
    {
        abort_unless(in_array($kind, ['promotion', 'graduation'], true), 404);

        $program = Program::findOrFail($request->input('program_id'));
        $this->assertCampusAllowed($program->campus_id);

        $model = $kind === 'promotion' ? PromotionPolicy::class : GraduationPolicy::class;
        $policy = $model::create($request->safe()->except('program_id') + ['program_id' => $program->id]);

        Audit::record("{$kind}_policy.create", $policy, null, $policy->only(['program_id', 'name']), $program->campus_id);

        return redirect()->route('admin.policies.index')->with('status', ucfirst($kind).' policy created.');
    }

    private function programOptions()
    {
        $campusIds = $this->scopedCampuses(request()->user())->pluck('id');

        return Program::whereIn('campus_id', $campusIds)
            ->with('campus')
            ->orderBy('code')
            ->get(['id', 'campus_id', 'code', 'name_en']);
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
