<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FeeCategory;
use App\Models\FeeType;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FeeTypeController extends Controller
{
    public function index(): View
    {
        return view('admin.fee-types.index', [
            'categories' => FeeCategory::with('types')->orderBy('name_en')->get(),
            'uncategorized' => FeeType::whereNull('category_id')->orderBy('code')->get(),
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name_en' => ['required', 'string', 'max:120'],
            'name_bn' => ['nullable', 'string', 'max:120'],
        ]);

        FeeCategory::create($data);

        return redirect()->route('admin.fee-types.index')->with('status', 'Category created.');
    }

    public function destroyCategory(FeeCategory $feeCategory): RedirectResponse
    {
        abort_if($feeCategory->types()->exists(), 422, 'Category has fee types; reassign them first.');
        $feeCategory->delete();

        return redirect()->route('admin.fee-types.index')->with('status', 'Category removed.');
    }

    public function storeType(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'category_id' => ['nullable', 'string', 'exists:fee_categories,id'],
            'code' => ['required', 'string', 'max:40', 'unique:fee_types,code'],
            'name_en' => ['required', 'string', 'max:160'],
            'name_bn' => ['nullable', 'string', 'max:160'],
            'is_recurring' => ['nullable', 'boolean'],
        ]);
        $data['is_recurring'] = $request->boolean('is_recurring');

        FeeType::create($data);

        return redirect()->route('admin.fee-types.index')->with('status', 'Fee type created.');
    }

    public function updateType(Request $request, FeeType $feeType): RedirectResponse
    {
        $data = $request->validate([
            'category_id' => ['nullable', 'string', 'exists:fee_categories,id'],
            'name_en' => ['required', 'string', 'max:160'],
            'name_bn' => ['nullable', 'string', 'max:160'],
            'is_recurring' => ['nullable', 'boolean'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);
        $data['is_recurring'] = $request->boolean('is_recurring');
        $data['category_id'] = $data['category_id'] ?: null;

        $feeType->update($data);

        return redirect()->route('admin.fee-types.index')->with('status', 'Fee type updated.');
    }

    public function destroyType(FeeType $feeType): RedirectResponse
    {
        abort_if($feeType->structureItems()->exists(), 422, 'Fee type is used in fee structures.');
        $feeType->delete();

        return redirect()->route('admin.fee-types.index')->with('status', 'Fee type removed.');
    }
}
