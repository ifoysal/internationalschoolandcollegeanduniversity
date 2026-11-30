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
use App\Http\Requests\Public\ContactMessageRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SiteController extends Controller
{
    public function home(): View
    {
        $institution = Institution::first();

        return view('public.home', [
            'institution' => $institution,
            'campuses' => Campus::where('status', 'active')->withCount('programs')->get(),
            'stats' => [
                'campuses' => Campus::where('status', 'active')->count(),
                'programs' => Program::where('status', 'active')->count(),
                'subjects' => Subject::where('status', 'active')->count(),
                'levels' => EducationLevel::count(),
            ],
            'announcements' => Announcement::published()
                ->whereNull('campus_id')
                ->latest('published_at')
                ->limit(5)
                ->get(),
            'events' => AcademicCalendarEvent::where('starts_on', '>=', now()->startOfMonth())
                ->orderBy('starts_on')
                ->limit(6)
                ->get(),
            'programs' => Program::where('status', 'active')
                ->with('educationLevel')
                ->orderBy('name_en')
                ->limit(8)
                ->get(),
            'levels' => EducationLevel::orderBy('code')->get(),
            'homepageSections' => \App\Models\CmsHomepageSection::with(['image', 'campus', 'educationLevel'])
                ->where('is_visible', true)
                ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
                ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))
                ->orderBy('sort_order')
                ->get(),
            'testimonials' => \App\Models\CmsTestimonial::published()->with('photo')->latest()->limit(6)->get(),
            'banners' => \App\Models\CmsBanner::with(['desktopImage', 'mobileImage'])
                ->where('placement', 'home_top')
                ->where('is_visible', true)
                ->orderBy('sort_order')
                ->get()
                ->filter->isCurrentlyVisible(),
            'heroBanner' => \App\Models\CmsBanner::with(['desktopImage', 'mobileImage'])
                ->where('placement', 'home_hero')
                ->where('is_visible', true)
                ->orderBy('sort_order')
                ->get()
                ->filter->isCurrentlyVisible()
                ->first(),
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
