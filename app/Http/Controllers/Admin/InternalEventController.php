<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InternalEventController extends Controller
{
    public function index(Request $request)
    {
        $events = Event::with(['campus', 'creator.profile'])
            ->withCount(['registrations as registered_count' => fn ($q) => $q->where('status', 'registered')])
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->latest('starts_at')
            ->paginate(20);

        return view('admin.internal-events.index', compact('events'));
    }

    public function create()
    {
        return view('admin.internal-events.form', [
            'event' => new Event,
            'campuses' => Campus::where('institution_id', auth()->user()->institution_id)->where('status', 'active')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $event = Event::create($data + [
            'institution_id' => $request->user()->institution_id,
            'created_by' => $request->user()->id,
        ]);

        Audit::record('event.created', $event, null, $event->only(['title', 'status', 'starts_at']), null, null);

        return redirect()->route('admin.internal-events.show', $event)->with('success', __('portal.events.created'));
    }

    public function show(Event $event)
    {
        $this->authorizeInstitution($event);
        $event->load(['campus', 'creator.profile']);
        $registrations = $event->registrations()
            ->with('user.profile')
            ->latest('registered_at')
            ->paginate(50);

        $users = User::where('institution_id', $event->institution_id)
            ->where('status', 'active')
            ->with('profile')
            ->orderBy('email')
            ->get()
            ->map(fn ($u) => ['id' => $u->id, 'name' => $u->profile?->full_name_en ?? $u->email])
            ->values();

        $registeredIds = $event->registrations()->pluck('user_id')->all();

        return view('admin.internal-events.show', compact('event', 'registrations', 'users', 'registeredIds'));
    }

    public function edit(Event $event)
    {
        $this->authorizeInstitution($event);
        return view('admin.internal-events.form', [
            'event' => $event,
            'campuses' => Campus::where('institution_id', auth()->user()->institution_id)->where('status', 'active')->get(),
        ]);
    }

    public function update(Request $request, Event $event)
    {
        $this->authorizeInstitution($event);
        $old = $event->only(['title', 'status', 'starts_at', 'venue']);
        $event->update($this->validated($request));
        Audit::record('event.updated', $event, $old, $event->only(['title', 'status', 'starts_at', 'venue']), null, null);

        return redirect()->route('admin.internal-events.show', $event)->with('success', __('portal.events.updated'));
    }

    public function publish(Event $event)
    {
        $this->authorizeInstitution($event);
        abort_unless($event->status === 'draft', 422);
        $event->update(['status' => 'published']);
        Audit::record('event.published', $event, ['status' => 'draft'], ['status' => 'published'], null, null);
        \App\Support\Webhook::dispatch($event->institution_id, 'event.published', [
            'event_id' => $event->id,
            'title' => $event->title,
            'starts_at' => $event->starts_at?->toIso8601String(),
        ]);

        return back()->with('success', __('portal.events.published'));
    }

    public function cancel(Request $request, Event $event)
    {
        $this->authorizeInstitution($event);
        abort_unless(in_array($event->status, ['draft', 'published']), 422);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:500']]);
        $old = $event->only(['status']);
        $event->update(['status' => 'cancelled']);
        Audit::record('event.cancelled', $event, $old, ['status' => 'cancelled'], null, $data['reason'] ?? null);

        return back()->with('success', __('portal.events.cancelled'));
    }

    public function storeRegistration(Request $request, Event $event)
    {
        $this->authorizeInstitution($event);
        abort_unless($event->status === 'published', 422, __('portal.events.not_published'));

        $data = $request->validate(['user_id' => ['required', 'string', 'exists:users,id']]);
        abort_unless($event->institution_id === User::findOrFail($data['user_id'])->institution_id, 422);

        $active = $event->registrations()->where('status', 'registered')->count();
        $status = ($event->capacity && $active >= $event->capacity) ? 'waitlisted' : 'registered';

        $registration = EventRegistration::updateOrCreate(
            ['event_id' => $event->id, 'user_id' => $data['user_id']],
            ['status' => $status, 'registered_at' => now()]
        );

        Audit::record('event.registered', $registration, null, $registration->only(['event_id', 'user_id', 'status']), null, null);

        return back()->with('success', __('portal.events.registered_ok'));
    }

    public function updateRegistration(Request $request, EventRegistration $registration)
    {
        $this->authorizeInstitution($registration->event);
        $data = $request->validate(['status' => ['required', 'in:registered,cancelled,waitlisted']]);
        $old = $registration->only(['status']);
        $registration->update($data);
        Audit::record('event.registration_updated', $registration, $old, $registration->only(['status']), null, null);

        return back()->with('success', __('portal.events.registration_updated'));
    }

    public function destroy(Event $event)
    {
        $this->authorizeInstitution($event);
        abort_if($event->registrations()->exists(), 422, __('portal.events.has_registrations'));
        $event->delete();
        Audit::record('event.deleted', $event, $event->only(['title', 'status']), null, null, null);

        return redirect()->route('admin.internal-events.index')->with('success', __('portal.events.deleted'));
    }

    private function authorizeInstitution(Event $event): void
    {
        abort_unless($event->institution_id === auth()->user()->institution_id, 404);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'campus_id' => ['nullable', 'string', 'exists:campuses,id'],
            'title' => ['required', 'string', 'max:190'],
            'title_bn' => ['nullable', 'string', 'max:190'],
            'description' => ['nullable', 'string', 'max:10000'],
            'description_bn' => ['nullable', 'string', 'max:10000'],
            'venue' => ['nullable', 'string', 'max:190'],
            'audience' => ['required', 'in:all,students,guardians,staff'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'capacity' => ['nullable', 'integer', 'min:1'],
            'status' => ['required', 'in:draft,published'],
        ]);
        if (! empty($data['campus_id'])) {
            abort_unless(
                \App\Models\Campus::where('id', $data['campus_id'])
                    ->where('institution_id', $request->user()->institution_id)->exists(),
                422
            );
        }
        $data['starts_at'] = \Carbon\Carbon::parse($data['starts_at']);
        $data['ends_at'] = isset($data['ends_at']) ? \Carbon\Carbon::parse($data['ends_at']) : null;

        return $data;
    }
}
