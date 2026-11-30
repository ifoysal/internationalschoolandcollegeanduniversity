<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BookAuthor;
use App\Models\BookCategory;
use App\Models\BookPublisher;
use App\Models\Campus;
use App\Models\Institution;
use App\Models\LibraryBranch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LibraryMastersController extends Controller
{
    public function index(): View
    {
        return view('admin.library-masters.index', [
            'branches' => LibraryBranch::with('campus')->orderBy('code')->get(),
            'categories' => BookCategory::with('parent')->orderBy('sort_order')->orderBy('name_en')->get(),
            'authors' => BookAuthor::orderBy('name')->get(),
            'publishers' => BookPublisher::orderBy('name')->get(),
            'campuses' => Campus::where('status', 'active')->orderBy('name_en')->get(),
        ]);
    }

    // ---- Branches ----

    public function storeBranch(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('library_branches', 'code')->where('institution_id', Institution::currentId())],
            'name_en' => ['required', 'string', 'max:191'],
            'name_bn' => ['nullable', 'string', 'max:191'],
            'campus_id' => ['nullable', 'exists:campuses,id'],
            'address' => ['nullable', 'string', 'max:1000'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:191'],
            'fine_per_day' => ['nullable', 'numeric', 'min:0'],
            'is_main' => ['nullable', 'boolean'],
        ]);

        $data['fine_per_day_poisha'] = \App\Support\Money::toPoisha($data['fine_per_day'] ?? 0);
        unset($data['fine_per_day']);

        DB::transaction(function () use ($data) {
            if ($data['is_main'] ?? false) {
                LibraryBranch::where('institution_id', Institution::currentId())->update(['is_main' => false]);
            }
            LibraryBranch::create($data + [
                'institution_id' => Institution::currentId(),
                'is_main' => (bool) ($data['is_main'] ?? false),
            ]);
        });

        return back()->with('status', 'Branch created.');
    }

    public function destroyBranch(LibraryBranch $branch): RedirectResponse
    {
        abort_if($branch->copies()->exists() || $branch->memberships()->exists(), 422, 'Cannot delete a branch with copies or members.');

        $branch->delete();

        return back()->with('status', 'Branch deleted.');
    }

    // ---- Categories ----

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name_en' => ['required', 'string', 'max:191'],
            'name_bn' => ['nullable', 'string', 'max:191'],
            'parent_id' => ['nullable', 'exists:book_categories,id'],
        ]);

        BookCategory::create($data + ['institution_id' => Institution::currentId()]);

        return back()->with('status', 'Category created.');
    }

    public function destroyCategory(BookCategory $category): RedirectResponse
    {
        abort_if($category->books()->exists() || $category->children()->exists(), 422, 'Cannot delete a category that has books or subcategories.');

        $category->delete();

        return back()->with('status', 'Category deleted.');
    }

    // ---- Authors ----

    public function storeAuthor(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'name_bn' => ['nullable', 'string', 'max:191'],
            'bio' => ['nullable', 'string', 'max:5000'],
        ]);

        BookAuthor::create($data + ['institution_id' => Institution::currentId()]);

        return back()->with('status', 'Author created.');
    }

    public function destroyAuthor(BookAuthor $author): RedirectResponse
    {
        $author->delete();

        return back()->with('status', 'Author deleted.');
    }

    // ---- Publishers ----

    public function storePublisher(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'name_bn' => ['nullable', 'string', 'max:191'],
            'address' => ['nullable', 'string', 'max:1000'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:191'],
        ]);

        BookPublisher::create($data + ['institution_id' => Institution::currentId()]);

        return back()->with('status', 'Publisher created.');
    }

    public function destroyPublisher(BookPublisher $publisher): RedirectResponse
    {
        abort_if($publisher->books()->exists(), 422, 'Cannot delete a publisher that has books.');

        $publisher->delete();

        return back()->with('status', 'Publisher deleted.');
    }
}
