<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\AssetCategory;
use App\Models\AssetMaintenance;
use App\Models\Campus;
use App\Models\Institution;
use App\Models\Student;
use App\Models\User;
use App\Support\Audit;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AssetController extends Controller
{
    public function index(): View
    {
        $assets = Asset::with(['campus', 'category', 'activeAssignment.assignee.profile', 'activeAssignment.student.user.profile'])
            ->when(request('q'), fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('asset_no', 'like', "%{$term}%")
                ->orWhere('name_en', 'like', "%{$term}%")
                ->orWhere('serial_no', 'like', "%{$term}%")))
            ->when(request('status'), fn ($q, $status) => $q->where('status', $status))
            ->when(request('category'), fn ($q, $cat) => $q->where('asset_category_id', $cat))
            ->orderBy('asset_no')
            ->paginate(25)
            ->withQueryString();

        return view('admin.assets.index', [
            'assets' => $assets,
            'categories' => AssetCategory::whereNull('parent_id')->orderBy('name_en')->get(),
            'allCategories' => AssetCategory::orderBy('name_en')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.assets.form', $this->formData(null));
    }

    public function store(Request $request): RedirectResponse
    {
        $asset = Asset::create($this->validated($request) + [
            'institution_id' => Institution::currentId(),
        ]);

        Audit::record('asset.create', $asset, null, $asset->only(['asset_no', 'name_en', 'status']), $asset->campus_id);

        return redirect()->route('admin.assets.edit', $asset)->with('status', 'Asset created.');
    }

    public function edit(Asset $asset): View
    {
        $asset->load(['assignments.assignee.profile', 'assignments.student.user.profile', 'maintenances.recorder']);

        return view('admin.assets.form', $this->formData($asset));
    }

    public function update(Request $request, Asset $asset): RedirectResponse
    {
        $old = $asset->only(['asset_no', 'name_en', 'asset_category_id', 'campus_id', 'condition', 'status']);
        $asset->update($this->validated($request));

        Audit::record('asset.update', $asset, $old, $asset->only(array_keys($old)), $asset->campus_id);

        return redirect()->route('admin.assets.edit', $asset)->with('status', 'Asset updated.');
    }

    public function destroy(Asset $asset): RedirectResponse
    {
        abort_if($asset->activeAssignment()->exists(), 422, 'Cannot delete an asset with an active assignment.');

        $asset->delete();

        Audit::record('asset.delete', $asset, $asset->only(['asset_no']), null, $asset->campus_id);

        return redirect()->route('admin.assets.index')->with('status', 'Asset deleted.');
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name_en' => ['required', 'string', 'max:191'],
            'name_bn' => ['nullable', 'string', 'max:191'],
            'parent_id' => ['nullable', 'exists:asset_categories,id'],
        ]);

        AssetCategory::create($data + [
            'institution_id' => Institution::currentId(),
            'status' => 'active',
        ]);

        return back()->with('status', 'Category added.');
    }

    public function destroyCategory(AssetCategory $category): RedirectResponse
    {
        abort_if($category->assets()->exists(), 422, 'Cannot delete a category with assets.');

        $category->delete();

        return back()->with('status', 'Category removed.');
    }

    public function storeAssignment(Request $request, Asset $asset): RedirectResponse
    {
        abort_if($asset->activeAssignment()->exists(), 422, 'Asset already has an active assignment.');

        $data = $request->validate([
            'assignee_user_id' => ['nullable', 'exists:users,id', 'required_without:student_id'],
            'student_id' => ['nullable', 'exists:students,id', 'required_without:assignee_user_id'],
            'assigned_on' => ['required', 'date'],
            'expected_return_on' => ['nullable', 'date', 'after_or_equal:assigned_on'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $assignment = AssetAssignment::create($data + [
            'asset_id' => $asset->id,
            'status' => 'active',
        ]);

        $asset->update(['status' => 'in_use']);

        Audit::record('asset.assign', $assignment, null, $assignment->only(['asset_id', 'assigned_on']), $asset->campus_id);

        return back()->with('status', 'Asset assigned.');
    }

    public function returnAssignment(Asset $asset, AssetAssignment $assignment): RedirectResponse
    {
        abort_unless($assignment->asset_id === $asset->id, 404);
        abort_unless($assignment->status === 'active', 422, 'Assignment is not active.');

        $assignment->update(['status' => 'returned', 'returned_on' => now()->toDateString()]);

        if (! $asset->activeAssignment()->exists()) {
            $asset->update(['status' => 'active']);
        }

        Audit::record('asset.return', $assignment, null, ['returned_on' => now()->toDateString()], $asset->campus_id);

        return back()->with('status', 'Asset returned.');
    }

    public function storeMaintenance(Request $request, Asset $asset): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['inspection', 'repair', 'servicing'])],
            'description' => ['required', 'string', 'max:1000'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'vendor' => ['nullable', 'string', 'max:191'],
            'maintained_on' => ['required', 'date'],
            'next_due_on' => ['nullable', 'date'],
            'status' => ['required', Rule::in(['open', 'completed'])],
        ]);

        $maintenance = AssetMaintenance::create([
            'asset_id' => $asset->id,
            'type' => $data['type'],
            'description' => $data['description'],
            'cost_poisha' => isset($data['cost']) && $data['cost'] !== '' ? Money::toPoisha($data['cost']) : null,
            'vendor' => $data['vendor'] ?? null,
            'maintained_on' => $data['maintained_on'],
            'next_due_on' => $data['next_due_on'] ?? null,
            'status' => $data['status'],
            'recorded_by' => $request->user()->id,
        ]);

        if ($data['status'] === 'open') {
            $asset->update(['status' => 'maintenance']);
        } elseif ($asset->status === 'maintenance' && ! $asset->maintenances()->where('status', 'open')->exists()) {
            $asset->update(['status' => 'active']);
        }

        Audit::record('asset.maintenance', $maintenance, null, $maintenance->only(['type', 'status', 'cost_poisha']), $asset->campus_id);

        return back()->with('status', 'Maintenance logged.');
    }

    private function formData(?Asset $asset): array
    {
        return [
            'asset' => $asset,
            'campuses' => Campus::where('status', 'active')->orderBy('name_en')->get(['id', 'name_en']),
            'categories' => AssetCategory::orderBy('name_en')->get(['id', 'name_en', 'parent_id']),
            'users' => User::with('profile:id,user_id,full_name_en')->orderBy('email')->limit(500)->get(['id', 'email', 'phone']),
            'students' => Student::with('user.profile')->orderBy('student_no')->limit(500)->get(),
        ];
    }

    private function validated(Request $request): array
    {
        $asset = $request->route('asset');
        $data = $request->validate([
            'campus_id' => ['nullable', 'exists:campuses,id'],
            'asset_category_id' => ['nullable', 'exists:asset_categories,id'],
            'asset_no' => [
                'required', 'string', 'max:40',
                Rule::unique('assets', 'asset_no')
                    ->where('institution_id', $request->user()->institution_id)
                    ->ignore($asset?->id),
            ],
            'name_en' => ['required', 'string', 'max:191'],
            'name_bn' => ['nullable', 'string', 'max:191'],
            'serial_no' => ['nullable', 'string', 'max:120'],
            'purchase_date' => ['nullable', 'date'],
            'purchase_price' => ['nullable', 'numeric', 'min:0'],
            'warranty_expiry_on' => ['nullable', 'date'],
            'condition' => ['required', Rule::in(['new', 'good', 'fair', 'poor'])],
            'status' => ['required', Rule::in(['active', 'in_use', 'maintenance', 'retired', 'disposed'])],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $price = $data['purchase_price'] ?? null;
        unset($data['purchase_price']);
        $data['purchase_price_poisha'] = $price !== null && $price !== '' ? Money::toPoisha($price) : null;

        return $data;
    }
}
