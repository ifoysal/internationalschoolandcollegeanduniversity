<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Campus;
use App\Models\CmsPage;
use App\Models\Program;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $urls = collect([
            ['loc' => route('public.home'), 'priority' => '1.0', 'changefreq' => 'weekly'],
            ['loc' => route('public.about'), 'priority' => '0.8', 'changefreq' => 'monthly'],
            ['loc' => route('public.programs.index'), 'priority' => '0.9', 'changefreq' => 'weekly'],
            ['loc' => route('public.campuses.index'), 'priority' => '0.8', 'changefreq' => 'monthly'],
            ['loc' => route('public.announcements.index'), 'priority' => '0.7', 'changefreq' => 'daily'],
            ['loc' => route('public.contact'), 'priority' => '0.6', 'changefreq' => 'monthly'],
            ['loc' => route('public.admissions.inquire'), 'priority' => '0.8', 'changefreq' => 'monthly'],
            ['loc' => route('public.admissions.visit'), 'priority' => '0.7', 'changefreq' => 'monthly'],
            ['loc' => route('public.faqs'), 'priority' => '0.5', 'changefreq' => 'monthly'],
            ['loc' => route('public.gallery.index'), 'priority' => '0.5', 'changefreq' => 'weekly'],
            ['loc' => route('public.events.index'), 'priority' => '0.7', 'changefreq' => 'weekly'],
            ['loc' => route('public.resources'), 'priority' => '0.6', 'changefreq' => 'weekly'],
            ['loc' => route('public.access'), 'priority' => '0.5', 'changefreq' => 'yearly'],
        ]);

        Program::where('status', 'active')->get(['slug', 'updated_at'])
            ->each(fn ($p) => $urls->push([
                'loc' => route('public.programs.show', $p),
                'lastmod' => $p->updated_at?->toDateString(),
                'priority' => '0.7', 'changefreq' => 'monthly',
            ]));

        Campus::where('status', 'active')->get(['slug', 'updated_at'])
            ->each(fn ($c) => $urls->push([
                'loc' => route('public.campuses.show', $c),
                'lastmod' => $c->updated_at?->toDateString(),
                'priority' => '0.7', 'changefreq' => 'monthly',
            ]));

        Announcement::published()->latest()->limit(200)->get(['slug', 'updated_at'])
            ->each(fn ($a) => $urls->push([
                'loc' => route('public.announcements.show', $a),
                'lastmod' => $a->updated_at?->toDateString(),
                'priority' => '0.6', 'changefreq' => 'weekly',
            ]));

        \App\Models\CmsGallery::get(['slug', 'updated_at'])
            ->each(fn ($g) => $urls->push([
                'loc' => route('public.gallery.show', $g),
                'lastmod' => $g->updated_at?->toDateString(),
                'priority' => '0.5', 'changefreq' => 'monthly',
            ]));

        \App\Models\CmsEvent::published()->get(['slug', 'updated_at'])
            ->each(fn ($e) => $urls->push([
                'loc' => route('public.events.show', $e),
                'lastmod' => $e->updated_at?->toDateString(),
                'priority' => '0.6', 'changefreq' => 'weekly',
            ]));

        CmsPage::published()->get(['slug', 'updated_at'])
            ->each(fn ($p) => $urls->push([
                'loc' => route('public.pages.show', $p),
                'lastmod' => $p->updated_at?->toDateString(),
                'priority' => '0.6', 'changefreq' => 'monthly',
            ]));

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n"
            . $urls->map(fn ($u) => '  <url>'
                . '<loc>'.e($u['loc']).'</loc>'
                . (isset($u['lastmod']) ? '<lastmod>'.$u['lastmod'].'</lastmod>' : '')
                . '<changefreq>'.$u['changefreq'].'</changefreq>'
                . '<priority>'.$u['priority'].'</priority>'
                . '</url>')->implode("\n")
            . "\n</urlset>";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
