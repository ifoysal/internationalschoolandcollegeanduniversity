<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\CmsDocument;
use App\Models\CmsFaq;
use App\Models\CmsGallery;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ContentController extends Controller
{
    public function faqs(): View
    {
        $groups = CmsFaq::where('is_visible', true)
            ->where('status', 'published')
            ->orderBy('scope_type')->orderBy('sort_order')
            ->get()
            ->groupBy(fn ($f) => $f->scope_type ?: 'general');

        return view('public.content.faqs', [
            'groups' => $groups,
            'allFaqs' => $groups->flatten(),
        ]);
    }

    public function gallery(): View
    {
        return view('public.content.gallery', [
            'galleries' => CmsGallery::with('coverImage', 'campus')
                ->withCount('items')
                ->latest()
                ->paginate(12),
        ]);
    }

    public function galleryShow(CmsGallery $gallery): View
    {
        return view('public.content.gallery-show', [
            'gallery' => $gallery->load(['items.media', 'campus', 'coverImage']),
        ]);
    }

    public function resources(): View
    {
        $documents = CmsDocument::published()
            ->with('campus')
            ->orderBy('category')->orderBy('title_en')
            ->get()
            ->groupBy('category');

        return view('public.content.resources', ['documents' => $documents]);
    }

    public function events(): View
    {
        return view('public.content.events', [
            'events' => \App\Models\CmsEvent::published()
                ->with(['campus', 'coverImage'])
                ->orderBy('starts_at')
                ->paginate(15),
        ]);
    }

    public function eventShow(\App\Models\CmsEvent $event): View
    {
        abort_unless($event->isLive(), 404);

        return view('public.content.event-show', [
            'event' => $event->load(['campus', 'coverImage']),
        ]);
    }

    public function download(CmsDocument $document): StreamedResponse
    {
        abort_unless($document->isLive(), 404);
        abort_if(empty($document->file_path), 404);

        $document->increment('download_count');

        return Storage::disk('public')->download(
            $document->file_path,
            $document->file_name ?? $document->title_en.'.'.pathinfo($document->file_path, PATHINFO_EXTENSION)
        );
    }
}
