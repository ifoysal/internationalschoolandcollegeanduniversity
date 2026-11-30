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
            'revisions' => $page->revisions()->with('editor')->latest('version_no')->limit(20)->get(),
        ]);
    }

    public function update(CmsPageRequest $request, CmsPage $page): RedirectResponse
    {
        $this->snapshot($page);
        $page->update($request->validated());

        Audit::record('cms_page.update', $page, null, $page->only(['title_en', 'type', 'status']), $page->campus_id);

        return redirect()->route('admin.cms-pages.index')->with('status', 'Page updated.');
    }

    public function submitForReview(CmsPage $page): RedirectResponse
    {
        $page->update(['status' => 'pending_review']);
        \App\Models\CmsPublicationApproval::create([
            'approvable_type' => $page->getMorphClass(),
            'approvable_id' => $page->id,
            'requested_by' => Auth::id(),
            'decision' => 'pending',
        ]);

        Audit::record('cms_page.submit_review', $page, null, ['status' => 'pending_review'], $page->campus_id);

        return redirect()->route('admin.cms-pages.edit', $page)->with('status', 'Page submitted for review.');
    }

    public function review(CmsPage $page, \Illuminate\Http\Request $request): RedirectResponse
    {
        $decision = $request->validate(['decision' => 'required|in:approved,rejected', 'note' => 'nullable|string|max:1000']);

        $page->update([
            'status' => $decision['decision'] === 'approved' ? 'approved' : 'draft',
            'approved_by' => $decision['decision'] === 'approved' ? Auth::id() : $page->approved_by,
        ]);

        \App\Models\CmsPublicationApproval::create([
            'approvable_type' => $page->getMorphClass(),
            'approvable_id' => $page->id,
            'requested_by' => Auth::id(),
            'approved_by' => Auth::id(),
            'decision' => $decision['decision'],
            'note' => $decision['note'] ?? null,
            'decided_at' => now(),
        ]);

        Audit::record('cms_page.review', $page, null, ['decision' => $decision['decision']], $page->campus_id);

        return redirect()->route('admin.cms-pages.edit', $page)->with('status', 'Review recorded.');
    }

    public function restoreRevision(CmsPage $page, \App\Models\CmsContentRevision $revision): RedirectResponse
    {
        abort_unless($revision->revisionable_type === $page->getMorphClass() && $revision->revisionable_id === $page->id, 404);

        $this->snapshot($page);
        $page->update($revision->snapshot);

        Audit::record('cms_page.restore_revision', $page, null, ['restored_version' => $revision->version_no], $page->campus_id);

        return redirect()->route('admin.cms-pages.edit', $page)->with('status', 'Restored revision v'.$revision->version_no.'.');
    }

    private function snapshot(CmsPage $page): void
    {
        $page->revisions()->create([
            'version_no' => ($page->revisions()->max('version_no') ?? 0) + 1,
            'snapshot' => $page->only(['title_en', 'title_bn', 'excerpt_en', 'excerpt_bn', 'body_en', 'body_bn', 'seo_title_en', 'seo_title_bn', 'seo_description_en', 'seo_description_bn', 'status']),
            'editor_id' => Auth::id(),
            'reason' => 'Update via admin',
        ]);
    }

    public function destroy(CmsPage $page): RedirectResponse
    {
        $page->delete();

        Audit::record('cms_page.delete', $page, null, null, $page->campus_id);

        return redirect()->route('admin.cms-pages.index')->with('status', 'Page deleted.');
    }
}
