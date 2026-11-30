<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\HomepageSectionRequest;
use App\Models\Campus;
use App\Models\CmsHomepageSection;
use App\Models\CmsMedia;
use App\Models\EducationLevel;
use App\Models\Institution;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class HomepageSectionController extends Controller
{
    public const TYPES = [
        'rich_text' => 'Rich text',
        'hero' => 'Hero banner',
        'announcement' => 'Announcement strip',
        'admission_campaign' => 'Admission campaign',
        'programs' => 'Program cards',
        'levels' => 'Education levels',
        'campuses' => 'Campus cards',
        'announcements' => 'Latest notices',
        'events' => 'Academic calendar',
        'stats' => 'Statistics',
        'cta' => 'Call to action',
        'gallery' => 'Gallery',
        'testimonials' => 'Testimonials',
        'image_text' => 'Image + text',
    ];

    public const DATA_SOURCES = [
        'manual' => 'Manual content',
        'programs' => 'Active programs',
        'levels' => 'Education levels',
        'campuses' => 'Active campuses',
        'announcements' => 'Published announcements',
        'events' => 'Upcoming calendar events',
    ];

    public function index(): View
    {
        $sections = CmsHomepageSection::with(['campus', 'educationLevel'])
            ->orderBy('sort_order')
            ->get();

        return view('admin.homepage-sections.index', compact('sections'));
    }

    public function create(): View
    {
        return view('admin.homepage-sections.form', [
            'section' => null,
            'types' => self::TYPES,
            'dataSources' => self::DATA_SOURCES,
            'campuses' => Campus::orderBy('name_en')->get(),
            'levels' => EducationLevel::orderBy('code')->get(),
            'media' => CmsMedia::where('kind', 'image')->latest()->limit(50)->get(),
        ]);
    }

    public function store(HomepageSectionRequest $request): RedirectResponse
    {
        $section = CmsHomepageSection::create($request->validated() + [
            'institution_id' => Institution::value('id'),
        ]);

        Audit::record('homepage_section.create', $section, null, $section->only(['type', 'title_en', 'sort_order']), $section->campus_id);

        return redirect()->route('admin.homepage-sections.index')->with('status', 'Section created.');
    }

    public function edit(CmsHomepageSection $section): View
    {
        return view('admin.homepage-sections.form', [
            'section' => $section,
            'types' => self::TYPES,
            'dataSources' => self::DATA_SOURCES,
            'campuses' => Campus::orderBy('name_en')->get(),
            'levels' => EducationLevel::orderBy('code')->get(),
            'media' => CmsMedia::where('kind', 'image')->latest()->limit(50)->get(),
        ]);
    }

    public function update(HomepageSectionRequest $request, CmsHomepageSection $section): RedirectResponse
    {
        $section->update($request->validated());

        Audit::record('homepage_section.update', $section, null, $section->only(['type', 'title_en', 'sort_order']), $section->campus_id);

        return redirect()->route('admin.homepage-sections.index')->with('status', 'Section updated.');
    }

    public function destroy(CmsHomepageSection $section): RedirectResponse
    {
        $section->delete();

        Audit::record('homepage_section.delete', $section, null, null, $section->campus_id);

        return redirect()->route('admin.homepage-sections.index')->with('status', 'Section deleted.');
    }
}
