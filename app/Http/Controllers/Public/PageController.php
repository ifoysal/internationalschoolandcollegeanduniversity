<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\CmsPage;
use App\Models\Institution;
use Illuminate\View\View;

class PageController extends Controller
{
    public function show(CmsPage $page): View
    {
        abort_unless($page->isLive(), 404);

        $isBn = app()->getLocale() === 'bn';
        $title = ($isBn && $page->title_bn) ? $page->title_bn : $page->title_en;
        $body = ($isBn && $page->body_bn) ? $page->body_bn : $page->body_en;
        $excerpt = ($isBn && $page->excerpt_bn) ? $page->excerpt_bn : $page->excerpt_en;
        $seoTitle = ($isBn && $page->seo_title_bn) ? $page->seo_title_bn : $page->seo_title_en;
        $seoDesc = ($isBn && $page->seo_description_bn) ? $page->seo_description_bn : $page->seo_description_en;

        return view('public.pages.show', [
            'page' => $page,
            'title' => $title,
            'body' => $body,
            'excerpt' => $excerpt,
            'seoTitle' => $seoTitle,
            'seoDesc' => $seoDesc,
            'institution' => $page->campus?->institution ?? Institution::first(),
        ]);
    }
}
