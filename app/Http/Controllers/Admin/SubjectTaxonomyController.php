<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SubjectCategory;
use App\Models\SubjectGroup;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Global subject taxonomy: categories and groups (shared reference data,
 * no institution scoping — same convention as the seeded reference data).
 */
class SubjectTaxonomyController extends Controller
{
    public function index(): View
    {
        return view('admin.subject-taxonomy.index', [
            'categories' => SubjectCategory::orderBy('name_en')->get(),
            'groups' => SubjectGroup::orderBy('name_en')->get(),
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name_en' => ['required', 'string', 'max:120'],
            'name_bn' => ['nullable', 'string', 'max:120'],
        ]);
        SubjectCategory::create($data);

        return back()->with('status', 'Subject category created.');
    }

    public function destroyCategory(SubjectCategory $category): RedirectResponse
    {
        abort_if(\App\Models\Subject::where('subject_category_id', $category->id)->exists(), 422, 'Category is in use by subjects.');
        $category->delete();

        return back()->with('status', 'Subject category deleted.');
    }

    public function storeGroup(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name_en' => ['required', 'string', 'max:120'],
            'name_bn' => ['nullable', 'string', 'max:120'],
        ]);
        SubjectGroup::create($data);

        return back()->with('status', 'Subject group created.');
    }

    public function destroyGroup(SubjectGroup $group): RedirectResponse
    {
        $group->delete();

        return back()->with('status', 'Subject group deleted.');
    }
}
