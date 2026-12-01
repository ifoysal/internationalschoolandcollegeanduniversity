<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Program;
use App\Models\ProgramGroup;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\SubjectCombination;
use App\Models\SubjectCombinationItem;
use App\Services\CampusScopeService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Program groups (elective groups) and their subject combinations —
 * e.g. Science group = Physics+Chemistry+Maths combination.
 */
class SubjectCombinationController extends Controller
{
    public function __construct(private CampusScopeService $scope) {}

    public function index(): View
    {
        $user = request()->user();
        $campusIds = $this->scope->campusIdsFor($user)?->all();

        $programs = Program::with(['campus:id,name_en'])
            ->when($campusIds !== null, fn ($q) => $q->whereIn('campus_id', $campusIds))
            ->orderBy('name_en')->get(['id', 'name_en', 'campus_id']);

        $groups = ProgramGroup::with(['combinations.items.subject:id,code,name_en', 'program:id,name_en'])
            ->whereIn('program_id', $programs->pluck('id'))
            ->orderBy('name')->get();

        return view('admin.combinations.index', [
            'programs' => $programs,
            'groups' => $groups,
            'subjects' => Subject::where('status', 'active')->orderBy('name_en')->get(['id', 'code', 'name_en']),
        ]);
    }

    public function storeGroup(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'program_id' => ['required', 'string', 'exists:programs,id'],
            'name' => ['required', 'string', 'max:60'],
        ]);
        $this->assertProgramScope($data['program_id']);

        ProgramGroup::create($data);
        Audit::record('program_group.create', null, null, $data);

        return back()->with('status', 'Group created.');
    }

    public function destroyGroup(ProgramGroup $group): RedirectResponse
    {
        $this->assertProgramScope($group->program_id);
        $group->delete();

        return back()->with('status', 'Group deleted.');
    }

    public function storeCombination(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'group_id' => ['required', 'string', 'exists:groups,id'],
            'name' => ['required', 'string', 'max:120'],
            'subject_ids' => ['nullable', 'array'],
            'subject_ids.*' => ['string', 'exists:subjects,id'],
        ]);
        $group = ProgramGroup::findOrFail($data['group_id']);
        $this->assertProgramScope($group->program_id);

        $combination = DB::transaction(function () use ($data) {
            $combination = SubjectCombination::create(['group_id' => $data['group_id'], 'name' => $data['name']]);
            foreach ($data['subject_ids'] ?? [] as $subjectId) {
                SubjectCombinationItem::create(['combination_id' => $combination->id, 'subject_id' => $subjectId]);
            }

            return $combination;
        });
        Audit::record('subject_combination.create', $combination, null, $data);

        return back()->with('status', 'Combination created.');
    }

    public function updateItems(Request $request, SubjectCombination $combination): RedirectResponse
    {
        $group = ProgramGroup::findOrFail($combination->group_id);
        $this->assertProgramScope($group->program_id);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'subject_ids' => ['nullable', 'array'],
            'subject_ids.*' => ['string', 'exists:subjects,id'],
        ]);

        $combination->update(['name' => $data['name']]);
        DB::transaction(function () use ($combination, $data) {
            $combination->items()->delete();
            foreach ($data['subject_ids'] ?? [] as $subjectId) {
                SubjectCombinationItem::create([
                    'combination_id' => $combination->id,
                    'subject_id' => $subjectId,
                ]);
            }
        });

        Audit::record('subject_combination.update_items', $combination, null, ['subject_ids' => $data['subject_ids'] ?? []]);

        return back()->with('status', 'Combination subjects updated.');
    }

    public function destroyCombination(SubjectCombination $combination): RedirectResponse
    {
        $group = ProgramGroup::findOrFail($combination->group_id);
        $this->assertProgramScope($group->program_id);
        $combination->delete();

        return back()->with('status', 'Combination deleted.');
    }

    private function assertProgramScope(string $programId): void
    {
        $program = Program::findOrFail($programId);
        $campusIds = $this->scope->campusIdsFor(request()->user());
        if ($campusIds !== null) {
            abort_unless(in_array($program->campus_id, $campusIds, true), 403);
        }
    }
}
