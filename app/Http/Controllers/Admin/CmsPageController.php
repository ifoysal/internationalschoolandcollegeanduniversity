<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CmsPageRequest;
use App\Models\Campus;
use App\Models\CmsMedia;
use App\Models\CmsPage;
use App\Models\EducationLevel;
use App\Models\Institution;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CmsPageController extends Controller
{
    public function index(): View
    {
        $pages = CmsPage::with(['campus', 'creator'])
            ->orderBy('type')->orderBy('sort_order')->orderBy('title_en')
            ->paginate(30);

        return view('admin.cms-pages.index', compact('pages'));
    }

    public function create(): View
    {
        return view('admin.cms-pages.form', [
            'page' => null,
            'parents' => CmsPage::orderBy('title_en')->get(['id', 'title_en', 'type']),
            'campuses' => Campus::orderBy('name_en')->get(),
            'levels' => EducationLevel::orderBy('code')->get(),
            'media' => CmsMedia::where('kind', 'image')->latest()->limit(50)->get(),
        ]);
    }

    public function store(CmsPageRequest $request): RedirectResponse
    {
        $page = CmsPage::create($request->validated() + [
            'institution_id' => Institution::value('id'),
            'created_by' => Auth::id(),
        ]);

        Audit::record('cms_page.create', $page, null, $page->only(['title_en', 'type', 'status']), $page->campus_id);

        return redirect()->route('admin.cms-pages.index')->with('status', 'Page created.');
    }

    public function edit(CmsPage $page): View
    {
        return view('admin.cms-pages.form', [
            'page' => $page,
            'parents' => CmsPage::where('id', '!=', $page->id)->orderBy('title_en')->get(['id', 'title_en', 'type']),
            'campuses' => Campus::orderBy('name_en')->get(),
            'levels' => EducationLevel::orderBy('code')->get(),
            'media' => CmsMedia::where('kind', 'image')->latest()->limit(50)->get(),
        ]);
    }

    public function update(CmsPageRequest $request, CmsPage $page): RedirectResponse
    {
        $page->update($request->validated());

        Audit::record('cms_page.update', $page, null, $page->only(['title_en', 'type', 'status']), $page->campus_id);

        return redirect()->route('admin.cms-pages.index')->with('status', 'Page updated.');
    }

    public function destroy(CmsPage $page): RedirectResponse
    {
        $page->delete();

        Audit::record('cms_page.delete', $page, null, null, $page->campus_id);

        return redirect()->route('admin.cms-pages.index')->with('status', 'Page deleted.');
    }
}
