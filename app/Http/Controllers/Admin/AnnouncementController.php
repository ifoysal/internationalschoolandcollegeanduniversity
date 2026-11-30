<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AnnouncementRequest;
use App\Models\AcademicYear;
use App\Models\Announcement;
use App\Models\Campus;
use App\Models\Institution;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function index(): View
    {
        $announcements = Announcement::with(['campus', 'academicYear'])
            ->latest()
            ->paginate(25);

        return view('admin.announcements.index', compact('announcements'));
    }

    public function create(): View
    {
        return view('admin.announcements.form', [
            'announcement' => null,
            'campuses' => Campus::orderBy('name_en')->get(),
            'academicYears' => AcademicYear::orderByDesc('starts_on')->get(),
            'media' => \App\Models\CmsMedia::where('kind', 'image')->latest()->limit(50)->get(),
        ]);
    }

    public function store(AnnouncementRequest $request): RedirectResponse
    {
        $announcement = Announcement::create(
            $request->validated() + [
                'institution_id' => Institution::currentId(),
                'created_by' => Auth::id(),
            ]
        );

        Audit::record('announcement.create', $announcement, null, $announcement->only(['title', 'type', 'status', 'published_at']), $announcement->campus_id);

        return redirect()->route('admin.announcements.index')->with('status', 'Announcement created.');
    }

    public function edit(Announcement $announcement): View
    {
        return view('admin.announcements.form', [
            'announcement' => $announcement,
            'campuses' => Campus::orderBy('name_en')->get(),
            'academicYears' => AcademicYear::orderByDesc('starts_on')->get(),
            'media' => \App\Models\CmsMedia::where('kind', 'image')->latest()->limit(50)->get(),
        ]);
    }

    public function update(AnnouncementRequest $request, Announcement $announcement): RedirectResponse
    {
        $announcement->update($request->validated());

        Audit::record('announcement.update', $announcement, null, $announcement->only(['title', 'type', 'status', 'published_at']), $announcement->campus_id);

        return redirect()->route('admin.announcements.index')->with('status', 'Announcement updated.');
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        $announcement->delete();

        Audit::record('announcement.delete', $announcement, null, null, $announcement->campus_id);

        return redirect()->route('admin.announcements.index')->with('status', 'Announcement deleted.');
    }
}
