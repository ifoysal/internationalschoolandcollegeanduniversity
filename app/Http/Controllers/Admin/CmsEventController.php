<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CmsEventRequest;
use App\Models\Campus;
use App\Models\CmsEvent;
use App\Models\CmsMedia;
use App\Models\Institution;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CmsEventController extends Controller
{
    public function index(): View
    {
        $events = CmsEvent::with(['campus', 'coverImage'])
            ->orderByDesc('starts_at')->orderBy('title_en')
            ->paginate(30);

        return view('admin.events.index', compact('events'));
    }

    public function create(): View
    {
        return view('admin.events.form', [
            'event' => null,
            'campuses' => Campus::orderBy('name_en')->get(),
            'media' => CmsMedia::where('kind', 'image')->latest()->limit(50)->get(),
        ]);
    }

    public function store(CmsEventRequest $request): RedirectResponse
    {
        $event = CmsEvent::create($request->validated() + [
            'institution_id' => Institution::value('id'),
            'created_by' => Auth::id(),
        ]);

        Audit::record('cms_event.create', $event, null, $event->only(['title_en', 'status']), $event->campus_id);

        return redirect()->route('admin.events.index')->with('status', 'Event created.');
    }

    public function edit(CmsEvent $event): View
    {
        return view('admin.events.form', [
            'event' => $event,
            'campuses' => Campus::orderBy('name_en')->get(),
            'media' => CmsMedia::where('kind', 'image')->latest()->limit(50)->get(),
        ]);
    }

    public function update(CmsEventRequest $request, CmsEvent $event): RedirectResponse
    {
        $event->update($request->validated());

        Audit::record('cms_event.update', $event, null, $event->only(['title_en', 'status']), $event->campus_id);

        return redirect()->route('admin.events.index')->with('status', 'Event updated.');
    }

    public function destroy(CmsEvent $event): RedirectResponse
    {
        $event->delete();
        Audit::record('cms_event.delete', $event, null, null, $event->campus_id);

        return redirect()->route('admin.events.index')->with('status', 'Event deleted.');
    }
}
