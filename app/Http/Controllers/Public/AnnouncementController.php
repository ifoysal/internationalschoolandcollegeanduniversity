<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Institution;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function index(\Illuminate\Http\Request $request): View
    {
        $announcements = Announcement::published()
            ->with(['campus'])
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->input('type')))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->string('q')->trim().'%';
                $q->where(fn ($w) => $w->where('title', 'like', $term)
                    ->orWhere('title_bn', 'like', $term)
                    ->orWhere('body', 'like', $term)
                    ->orWhere('body_bn', 'like', $term));
            })
            ->latest('published_at')
            ->paginate(15)
            ->withQueryString();

        return view('public.announcements.index', [
            'announcements' => $announcements,
            'institution' => Institution::first(),
            'types' => ['notice', 'news', 'event', 'circular'],
            'currentType' => $request->input('type'),
            'query' => $request->input('q'),
        ]);
    }

    public function show(Announcement $announcement): View
    {
        abort_unless(
            $announcement->status === 'published'
                && $announcement->published_at !== null
                && $announcement->published_at <= now(),
            404
        );

        return view('public.announcements.show', [
            'announcement' => $announcement,
            'institution' => $announcement->institution ?? Institution::first(),
        ]);
    }
}
