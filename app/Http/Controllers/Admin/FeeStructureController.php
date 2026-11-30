<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Campus;
use App\Models\FeeStructure;
use App\Models\FeeType;
use App\Models\Program;
use App\Models\SchoolClass;
use App\Services\CampusScopeService;
use App\Support\Audit;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FeeStructureController extends Controller
{
    public function __construct(private CampusScopeService $scope) {}

    public function index(): View
    {
        $campusIds = $this->scopedCampusIds(request()->user());

        $structures = FeeStructure::whereIn('campus_id', $campusIds)
            ->with(['campus', 'academicYear', 'program', 'class', 'items'])
            ->when(request('campus_id'), fn ($q, $v) => $q->where('campus_id', $v))
            ->when(request('academic_year_id'), fn ($q, $v) => $q->where('academic_year_id', $v))
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.fee-structures.index', [
            'structures' => $structures,
            'campuses' => $this->campusOptions($campusIds),
            'academicYears' => AcademicYear::where('institution_id', request()->user()->institution_id)->orderByDesc('starts_on')->get(['id', 'name']),
        ]);
    }

    public function create(): View
    {
        return view('admin.fee-structures.form', $this->formData(null));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $this->assertCampusAllowed($data['campus_id']);
        $this->assertProgramInCampus($data);

        $structure = DB::transaction(function () use ($data) {
            $structure = FeeStructure::create(collect($data)->except('items')->all());
            $this->syncItems($structure, $data['items'] ?? []);

            return $structure;
        });

        Audit::record('fee_structure.create', $structure, null, $structure->only(['campus_id', 'academic_year_id', 'name', 'status']), $structure->campus_id);

        return redirect()->route('admin.fee-structures.index')->with('status', 'Fee structure created.');
    }

    public function edit(FeeStructure $feeStructure): View
    {
        $this->assertCampusAllowed($feeStructure->campus_id);
        $feeStructure->load('items');

        return view('admin.fee-structures.form', $this->formData($feeStructure));
    }

    public function update(Request $request, FeeStructure $feeStructure): RedirectResponse
    {
        $this->assertCampusAllowed($feeStructure->campus_id);
        $data = $this->validated($request);
        $this->assertCampusAllowed($data['campus_id']);
        $this->assertProgramInCampus($data);

        DB::transaction(function () use ($feeStructure, $data) {
            $feeStructure->update(collect($data)->except('items')->all());
            $this->syncItems($feeStructure, $data['items'] ?? []);
        });

        Audit::record('fee_structure.update', $feeStructure, null, $feeStructure->only(['campus_id', 'name', 'status']), $feeStructure->campus_id);

        return redirect()->route('admin.fee-structures.index')->with('status', 'Fee structure updated.');
    }

    public function destroy(FeeStructure $feeStructure): RedirectResponse
    {
        $this->assertCampusAllowed($feeStructure->campus_id);
        abort_if($feeStructure->assignments()->exists(), 422, 'Structure is assigned to students.');

        Audit::record('fee_structure.delete', $feeStructure, $feeStructure->only(['name']), null, $feeStructure->campus_id);
        $feeStructure->delete();

        return redirect()->route('admin.fee-structures.index')->with('status', 'Fee structure removed.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'campus_id' => ['required', 'string'],
            'academic_year_id' => ['required', 'string'],
            'program_id' => ['nullable', 'string'],
            'class_id' => ['nullable', 'string'],
            'name' => ['required', 'string', 'max:160'],
            'status' => ['required', Rule::in(['draft', 'active', 'closed'])],
            'items' => ['array'],
            'items.*.fee_type_id' => ['required', 'string', 'exists:fee_types,id'],
            'items.*.amount' => ['required', 'numeric', 'min:0'],
            'items.*.frequency' => ['required', Rule::in(['one_time', 'monthly', 'term'])],
            'items.*.due_day' => ['nullable', 'integer', 'min:1', 'max:31'],
        ]);

        // Convert BDT amounts to poisha.
        $data['items'] = collect($request->input('items', []))
            ->filter(fn ($i) => ($i['fee_type_id'] ?? null) && ($i['amount'] ?? null) !== '' && ($i['amount'] ?? null) !== null)
            ->map(fn ($i) => [
                'fee_type_id' => $i['fee_type_id'],
                'amount_poisha' => Money::toPoisha($i['amount']),
                'frequency' => $i['frequency'],
                'due_day' => $i['due_day'] ?? null,
            ])->values()->all();

        return $data;
    }

    private function syncItems(FeeStructure $structure, array $items): void
    {
        $structure->items()->delete();
        foreach ($items as $item) {
            $structure->items()->create($item);
        }
    }

    private function assertProgramInCampus(array $data): void
    {
        if (! empty($data['program_id'])) {
            $ok = Program::whereKey($data['program_id'])->where('campus_id', $data['campus_id'])->exists();
            abort_unless($ok, 422, 'Program does not belong to the selected campus.');
        }
        if (! empty($data['class_id'])) {
            $ok = SchoolClass::whereKey($data['class_id'])->where('campus_id', $data['campus_id'])->exists();
            abort_unless($ok, 422, 'Class does not belong to the selected campus.');
        }
    }

    private function formData(?FeeStructure $structure): array
    {
        $user = request()->user();
        $campusIds = $this->scopedCampusIds($user);

        return [
            'structure' => $structure,
            'campuses' => Campus::whereIn('id', $campusIds)->orderBy('code')->get(['id', 'code', 'name_en']),
            'academicYears' => AcademicYear::where('institution_id', $user->institution_id)->orderByDesc('starts_on')->get(['id', 'name']),
            'programs' => Program::whereIn('campus_id', $campusIds)->orderBy('code')->get(['id', 'campus_id', 'code', 'name_en']),
            'classes' => SchoolClass::whereIn('campus_id', $campusIds)->orderBy('sequence')->get(['id', 'campus_id', 'name_en']),
            'feeTypes' => FeeType::where('status', 'active')->orderBy('code')->get(['id', 'code', 'name_en']),
        ];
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

    private function campusOptions($campusIds)
    {
        return Campus::whereIn('id', $campusIds)->orderBy('code')->get(['id', 'code', 'name_en']);
    }
}
