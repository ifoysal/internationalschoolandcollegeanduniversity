<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function index(): View
    {
        $announcements = Announcement::published()
            ->with(['campus'])
            ->latest('published_at')
            ->paginate(15);

        return view('public.announcements.index', compact('announcements'));
    }

    public function show(Announcement $announcement): View
    {
        abort_unless(
            $announcement->status === 'published'
                && $announcement->published_at !== null
                && $announcement->published_at <= now(),
            404
        );

        return view('public.announcements.show', ['announcement' => $announcement]);
    }
}
