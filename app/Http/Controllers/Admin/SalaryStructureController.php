<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campus;
use App\Models\SalaryStructure;
use App\Services\CampusScopeService;
use App\Support\Audit;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SalaryStructureController extends Controller
{
    public function __construct(private CampusScopeService $scope) {}

    public function index(): View
    {
        $campusIds = $this->scopedCampusIds(request()->user());

        return view('admin.salary-structures.index', [
            'structures' => SalaryStructure::where(fn ($q) => $q->whereNull('campus_id')->orWhereIn('campus_id', $campusIds))
                ->with(['campus:id,name_en', 'components'])
                ->orderBy('code')->paginate(25)->withQueryString(),
            'campuses' => Campus::whereIn('id', $campusIds)->orderBy('code')->get(['id', 'code', 'name_en']),
        ]);
    }

    public function create(): View
    {
        return view('admin.salary-structures.form', $this->formData(null));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        if (! empty($data['campus_id'])) {
            $this->assertCampusAllowed($data['campus_id']);
        }

        $structure = DB::transaction(function () use ($data) {
            $structure = SalaryStructure::create(collect($data)->except('components')->all());
            $this->syncComponents($structure, $data['components'] ?? []);

            return $structure;
        });

        Audit::record('salary_structure.create', $structure, null, null, $structure->campus_id);

        return redirect()->route('admin.salary-structures.index')->with('status', 'Salary structure created.');
    }

    public function edit(SalaryStructure $salaryStructure): View
    {
        $this->assertStructureAccess($salaryStructure);
        $salaryStructure->load('components');

        return view('admin.salary-structures.form', $this->formData($salaryStructure));
    }

    public function update(Request $request, SalaryStructure $salaryStructure): RedirectResponse
    {
        $this->assertStructureAccess($salaryStructure);
        $data = $this->validated($request);
        if (! empty($data['campus_id'])) {
            $this->assertCampusAllowed($data['campus_id']);
        }

        DB::transaction(function () use ($salaryStructure, $data) {
            $salaryStructure->update(collect($data)->except('components')->all());
            $this->syncComponents($salaryStructure, $data['components'] ?? []);
        });

        Audit::record('salary_structure.update', $salaryStructure, null, null, $salaryStructure->campus_id);

        return redirect()->route('admin.salary-structures.index')->with('status', 'Salary structure updated.');
    }

    public function destroy(SalaryStructure $salaryStructure): RedirectResponse
    {
        $this->assertStructureAccess($salaryStructure);
        abort_if($salaryStructure->assignments()->exists(), 422, 'Structure is assigned to employees.');

        Audit::record('salary_structure.delete', $salaryStructure, null, null, $salaryStructure->campus_id);
        $salaryStructure->delete();

        return redirect()->route('admin.salary-structures.index')->with('status', 'Salary structure removed.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'campus_id' => ['nullable', 'string'],
            'code' => ['required', 'string', 'max:40'],
            'name_en' => ['required', 'string', 'max:160'],
            'name_bn' => ['nullable', 'string', 'max:160'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'components' => ['array'],
            'components.*.code' => ['required', 'string', 'max:40'],
            'components.*.name_en' => ['required', 'string', 'max:160'],
            'components.*.type' => ['required', Rule::in(['earning', 'deduction'])],
            'components.*.calc_method' => ['required', Rule::in(['fixed', 'percent_of_basic'])],
            'components.*.amount' => ['nullable', 'numeric', 'min:0'],
            'components.*.percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'components.*.is_taxable' => ['nullable', 'boolean'],
        ]);

        $data['components'] = collect($request->input('components', []))
            ->filter(fn ($c) => ($c['code'] ?? null) && ($c['name_en'] ?? null))
            ->map(fn ($c, $i) => [
                'code' => $c['code'],
                'name_en' => $c['name_en'],
                'name_bn' => $c['name_bn'] ?? null,
                'type' => $c['type'],
                'calc_method' => $c['calc_method'],
                'amount_poisha' => ($c['calc_method'] ?? 'fixed') === 'fixed' && isset($c['amount']) ? Money::toPoisha($c['amount']) : null,
                'percent_bp' => ($c['calc_method'] ?? '') === 'percent_of_basic' && isset($c['percent']) ? (int) round($c['percent'] * 100) : null,
                'is_taxable' => $request->boolean("components.$i.is_taxable"),
                'sort_order' => $i,
            ])->values()->all();

        return $data;
    }

    private function syncComponents(SalaryStructure $structure, array $components): void
    {
        $structure->components()->delete();
        foreach ($components as $component) {
            $structure->components()->create($component);
        }
    }

    private function formData(?SalaryStructure $structure): array
    {
        $user = request()->user();
        $campusIds = $this->scopedCampusIds($user);

        return [
            'structure' => $structure,
            'campuses' => Campus::whereIn('id', $campusIds)->orderBy('code')->get(['id', 'code', 'name_en']),
        ];
    }

    private function assertStructureAccess(SalaryStructure $structure): void
    {
        if ($structure->campus_id) {
            $this->assertCampusAllowed($structure->campus_id);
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
