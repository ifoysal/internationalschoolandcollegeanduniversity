<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WebhookEndpoint;
use App\Models\WebhookEvent;
use App\Support\Audit;
use Illuminate\Http\Request;

class WebhookEndpointController extends Controller
{
    private const KNOWN_EVENTS = ['event.published', 'notice.published', 'payment.verified', 'result.published'];

    public function index()
    {
        $endpoints = WebhookEndpoint::where('institution_id', auth()->user()->institution_id)
            ->withCount(['events_log as delivered_count' => fn ($q) => $q->where('status', 'delivered')])
            ->withCount(['events_log as failed_count' => fn ($q) => $q->where('status', 'failed')])
            ->latest()
            ->get();

        $recentEvents = WebhookEvent::whereHas('endpoint', fn ($q) => $q->where('institution_id', auth()->user()->institution_id))
            ->with('endpoint:id,url')
            ->latest()
            ->limit(20)
            ->get();

        return view('admin.webhooks.index', compact('endpoints', 'recentEvents'));
    }

    public function create()
    {
        return view('admin.webhooks.form', ['endpoint' => new WebhookEndpoint, 'events' => self::KNOWN_EVENTS]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['institution_id'] = $request->user()->institution_id;
        $data['secret'] = $data['secret'] ?? \Illuminate\Support\Str::random(32);
        $data['secret_hash'] = hash('sha256', $data['secret']);

        $endpoint = WebhookEndpoint::create($data);
        Audit::record('webhook.created', $endpoint, null, $endpoint->only(['url', 'events', 'is_active']), null, null);

        return redirect()->route('admin.webhooks.index')->with('success', __('portal.webhooks.created', ['secret' => $data['secret'] ?? '—']));
    }

    public function edit(WebhookEndpoint $endpoint)
    {
        $this->authorizeInstitution($endpoint);

        return view('admin.webhooks.form', ['endpoint' => $endpoint, 'events' => self::KNOWN_EVENTS]);
    }

    public function update(Request $request, WebhookEndpoint $endpoint)
    {
        $this->authorizeInstitution($endpoint);
        $data = $this->validated($request);
        if (! empty($data['secret'])) {
            $data['secret_hash'] = hash('sha256', $data['secret']);
        }

        $old = $endpoint->only(['url', 'events', 'is_active']);
        $endpoint->update($data);
        Audit::record('webhook.updated', $endpoint, $old, $endpoint->only(['url', 'events', 'is_active']), null, null);

        return redirect()->route('admin.webhooks.index')->with('success', __('portal.webhooks.updated'));
    }

    public function destroy(WebhookEndpoint $endpoint)
    {
        $this->authorizeInstitution($endpoint);
        $endpoint->delete();
        Audit::record('webhook.deleted', $endpoint, $endpoint->only(['url']), null, null, null);

        return back()->with('success', __('portal.webhooks.deleted'));
    }

    private function authorizeInstitution(WebhookEndpoint $endpoint): void
    {
        abort_unless($endpoint->institution_id === auth()->user()->institution_id, 404);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'url' => ['required', 'url', 'max:500'],
            'secret' => ['nullable', 'string', 'min:16', 'max:200'],
            'events' => ['nullable', 'array'],
            'events.*' => ['string', 'max:80'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['is_active'] = $request->boolean('is_active');
        $data['events'] = $data['events'] ?? [];

        return $data;
    }
}
