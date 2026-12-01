<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicCalendarEvent;
use App\Models\AcademicYear;
use App\Models\Campus;
use App\Services\CampusScopeService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AcademicCalendarController extends Controller
{
    private const TYPES = ['holiday', 'exam', 'event', 'academic', 'other'];

    public function __construct(private CampusScopeService $scope) {}

    public function index(): View
    {
        $user = request()->user();
        $campusIds = $this->scope->campusIdsFor($user);

        $events = AcademicCalendarEvent::with(['academicYear:id,name', 'campus:id,name_en'])
            ->when($campusIds !== null, fn ($q) => $q->where(fn ($w) => $w->whereIn('campus_id', $campusIds)->orWhereNull('campus_id')))
            ->when(request('year'), fn ($q, $y) => $q->where('academic_year_id', $y))
            ->when(request('type'), fn ($q, $t) => $q->where('type', $t))
            ->orderBy('starts_on')->orderBy('title')
            ->paginate(40)->withQueryString();

        return view('admin.calendar.index', [
            'events' => $events,
            'years' => AcademicYear::where('institution_id', $user->institution_id)->orderByDesc('starts_on')->get(['id', 'name']),
            'campuses' => Campus::where('institution_id', $user->institution_id)->orderBy('name_en')->get(['id', 'name_en']),
            'types' => self::TYPES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateData($request);
        $this->assertScope($data['campus_id'] ?? null, $data['academic_year_id']);

        $event = AcademicCalendarEvent::create($data);
        Audit::record('calendar_event.create', $event, null, $event->only(['title', 'type', 'starts_on']), $event->campus_id);

        return redirect()->route('admin.calendar.index')->with('status', 'Calendar event created.');
    }

    public function update(Request $request, AcademicCalendarEvent $event): RedirectResponse
    {
        $data = $this->validateData($request);
        $this->assertScope($data['campus_id'] ?? null, $data['academic_year_id']);

        $event->update($data);
        Audit::record('calendar_event.update', $event, null, $event->only(['title', 'type', 'starts_on']), $event->campus_id);

        return redirect()->route('admin.calendar.index')->with('status', 'Calendar event updated.');
    }

    public function destroy(AcademicCalendarEvent $event): RedirectResponse
    {
        Audit::record('calendar_event.delete', $event, null, null, $event->campus_id);
        $event->delete();

        return redirect()->route('admin.calendar.index')->with('status', 'Calendar event deleted.');
    }

    private function validateData(Request $request): array
    {
        return $request->validate([
            'academic_year_id' => ['required', 'string', 'exists:academic_years,id'],
            'campus_id' => ['nullable', 'string', 'exists:campuses,id'],
            'title' => ['required', 'string', 'max:200'],
            'type' => ['required', 'in:'.implode(',', self::TYPES)],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
        ]);
    }

    private function assertScope(?string $campusId, string $yearId): void
    {
        $user = request()->user();
        $year = AcademicYear::findOrFail($yearId);
        abort_unless($year->institution_id === $user->institution_id, 404);
        if ($campusId) {
            $campus = Campus::findOrFail($campusId);
            abort_unless($campus->institution_id === $user->institution_id, 404);
        }
    }
}
