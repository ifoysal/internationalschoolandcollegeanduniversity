<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CmsBannerRequest;
use App\Models\Campus;
use App\Models\CmsBanner;
use App\Models\CmsMedia;
use App\Models\EducationLevel;
use App\Models\Institution;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CmsBannerController extends Controller
{
    public function index(): View
    {
        $banners = CmsBanner::with(['desktopImage', 'campus'])->orderBy('placement')->orderBy('sort_order')->paginate(30);

        return view('admin.banners.index', compact('banners'));
    }

    public function create(): View
    {
        return view('admin.banners.form', $this->formData(null));
    }

    public function store(CmsBannerRequest $request): RedirectResponse
    {
        $banner = CmsBanner::create($request->validated() + [
            'institution_id' => Institution::value('id'),
            'is_visible' => $request->boolean('is_visible'),
        ]);

        Audit::record('cms_banner.create', $banner, null, $banner->only(['title_en', 'placement']), $banner->campus_id);

        return redirect()->route('admin.banners.index')->with('status', 'Banner created.');
    }

    public function edit(CmsBanner $banner): View
    {
        return view('admin.banners.form', $this->formData($banner) + ['banner' => $banner]);
    }

    public function update(CmsBannerRequest $request, CmsBanner $banner): RedirectResponse
    {
        $banner->update($request->validated() + ['is_visible' => $request->boolean('is_visible')]);

        Audit::record('cms_banner.update', $banner, null, $banner->only(['title_en', 'placement']), $banner->campus_id);

        return redirect()->route('admin.banners.index')->with('status', 'Banner updated.');
    }

    public function destroy(CmsBanner $banner): RedirectResponse
    {
        $banner->delete();
        Audit::record('cms_banner.delete', $banner, null, null, $banner->campus_id);

        return redirect()->route('admin.banners.index')->with('status', 'Banner deleted.');
    }

    private function formData(?CmsBanner $banner): array
    {
        return [
            'banner' => $banner,
            'placements' => ['home_hero' => 'Home — Hero', 'home_top' => 'Home — Top strip', 'home_bottom' => 'Home — Bottom', 'sidebar' => 'Sidebar', 'page_top' => 'Page top'],
            'media' => CmsMedia::where('kind', 'image')->latest()->limit(80)->get(),
            'campuses' => Campus::orderBy('name_en')->get(),
            'levels' => EducationLevel::orderBy('code')->get(),
        ];
    }
}
