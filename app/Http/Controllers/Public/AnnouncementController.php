<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Institution;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function index(): View
    {
        $announcements = Announcement::published()
            ->with(['campus'])
            ->latest('published_at')
            ->paginate(15);

        return view('public.announcements.index', [
            'announcements' => $announcements,
            'institution' => Institution::first(),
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
