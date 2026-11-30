<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Campus;
use App\Models\ContactMessage;
use App\Models\EducationLevel;
use App\Models\Institution;
use App\Models\Program;
use App\Models\Subject;
use App\Models\AcademicCalendarEvent;
use App\Models\Student;
use App\Models\Employee;
use App\Http\Requests\Public\ContactMessageRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SiteController extends Controller
{
    public function home(): View
    {
        $institution = Institution::first();
        $campuses = Campus::where('status', 'active')->with('coverImage')->withCount('programs')->get();
        $homeBanners = \App\Models\CmsBanner::with(['desktopImage', 'mobileImage'])
            ->whereIn('placement', ['home_top', 'home_hero'])
            ->where('is_visible', true)
            ->orderBy('sort_order')
            ->get()
            ->filter->isCurrentlyVisible();

        return view('public.home', [
            'institution' => $institution,
            'campuses' => $campuses,
            'stats' => [
                'campuses' => $campuses->count(),
                'programs' => Program::where('status', 'active')->count(),
                'subjects' => Subject::where('status', 'active')->count(),
                'levels' => EducationLevel::count(),
                'students' => Student::where('status', 'active')->count(),
                'employees' => Employee::where('status', 'active')->count(),
            ],
            'admissionSessions' => \App\Models\AdmissionSession::where('status', 'open')
                ->where('closes_on', '>=', now()->toDateString())
                ->with(['campus', 'academicYear'])
                ->orderBy('closes_on')
                ->limit(3)
                ->get(),
            'galleryItems' => \App\Models\CmsGalleryItem::with(['media', 'gallery'])
                ->whereHas('media', fn ($q) => $q->where('visibility', 'public'))
                ->orderBy('created_at', 'desc')
                ->limit(8)
                ->get(),
            'announcements' => Announcement::published()
                ->whereNull('campus_id')
                ->with('coverImage')
                ->latest('published_at')
                ->limit(5)
                ->get(),
            'events' => AcademicCalendarEvent::where('starts_on', '>=', now()->startOfMonth())
                ->orderBy('starts_on')
                ->limit(6)
                ->get(),
            'upcomingEvents' => \App\Models\CmsEvent::published()
                ->where('starts_at', '>=', now()->subDay())
                ->with('campus')
                ->orderBy('starts_at')
                ->limit(4)
                ->get(),
            'programs' => Program::where('status', 'active')
                ->with('educationLevel', 'campus')
                ->orderBy('name_en')
                ->limit(8)
                ->get(),
            'levels' => EducationLevel::withCount(['programs' => fn ($q) => $q->where('status', 'active')])
                ->orderBy('code')
                ->get(),
            'curricula' => \App\Models\Curriculum::orderBy('name_en')->get(['id', 'code', 'name_en', 'name_bn']),
            'facilityCounts' => [
                'library' => \App\Models\Book::count(),
                'transport' => \App\Models\Vehicle::where('status', 'active')->count(),
                'hostel' => \App\Models\HostelBed::where('status', '!=', 'repair')->count(),
            ],
            'homepageSections' => \App\Models\CmsHomepageSection::with(['image', 'campus', 'educationLevel'])
                ->where('is_visible', true)
                ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
                ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))
                ->orderBy('sort_order')
                ->get(),
            'testimonials' => \App\Models\CmsTestimonial::published()->with('photo')->latest()->limit(6)->get(),
            'banners' => $homeBanners->where('placement', 'home_top')->values(),
            'heroBanner' => $homeBanners->where('placement', 'home_hero')->first(),
        ]);
    }

    public function about(): View
    {
        $institution = Institution::first();

        return view('public.about', [
            'institution' => $institution,
            'campuses' => Campus::where('status', 'active')->get(),
            'levels' => EducationLevel::orderBy('code')->get(),
            'leadership' => \App\Models\CmsLeadershipMessage::published()
                ->with('photo')
                ->where(fn ($q) => $q->whereNull('page_slug')->orWhere('page_slug', 'about'))
                ->orderBy('person_name')
                ->get(),
        ]);
    }

    public function switchLocale(string $locale): RedirectResponse
    {
        abort_unless(in_array($locale, \App\Http\Middleware\SetLocale::LOCALES, true), 404);

        session(['locale' => $locale]);

        return redirect()->back();
    }

    public function robots(): \Illuminate\Http\Response
    {
        $body = "User-agent: *\n"
            ."Allow: /\n"
            ."Disallow: /admin\n"
            ."Disallow: /portal\n"
            ."Disallow: /dashboard\n"
            ."Disallow: /login\n"
            ."Disallow: /me\n\n"
            .'Sitemap: '.rtrim(config('app.url'), '/').'/sitemap.xml'."\n";

        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function access(): View
    {
        return view('public.access', [
            'institution' => Institution::first(),
        ]);
    }

    public function contact(): View
    {
        return view('public.contact', [
            'institution' => Institution::first(),
            'campuses' => Campus::where('status', 'active')->get(),
        ]);
    }

    public function contactStore(ContactMessageRequest $request): RedirectResponse
    {
        $institution = Institution::first();

        ContactMessage::create($request->validated() + [
            'institution_id' => $institution?->id,
        ]);

        return redirect()->route('public.contact')
            ->with('status', 'Thank you! Your message has been received. We will get back to you soon.');
    }
}
