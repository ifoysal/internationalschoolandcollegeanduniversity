<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TransportRouteRequest;
use App\Models\Campus;
use App\Models\Institution;
use App\Models\TransportRoute;
use App\Models\TransportRouteStop;
use App\Models\TransportStop;
use App\Support\Audit;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TransportRouteController extends Controller
{
    public function index(): View
    {
        $routes = TransportRoute::with(['campus', 'stops'])
            ->withCount('allocations')
            ->when(request('q'), fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('code', 'like', "%{$term}%")
                ->orWhere('name_en', 'like', "%{$term}%")
                ->orWhere('name_bn', 'like', "%{$term}%")))
            ->when(request('status'), fn ($q, $status) => $q->where('status', $status))
            ->orderBy('code')
            ->paginate(25)
            ->withQueryString();

        return view('admin.transport-routes.index', compact('routes'));
    }

    public function create(): View
    {
        return view('admin.transport-routes.form', $this->formData(null));
    }

    public function store(TransportRouteRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['monthly_fee_poisha'] = Money::toPoisha($data['monthly_fee'] ?? 0) ?: null;
        unset($data['monthly_fee']);

        $route = TransportRoute::create($data + ['institution_id' => Institution::value('id')]);

        Audit::record('transport_route.create', $route, null, $route->only(['code', 'name_en', 'status']), null);

        return redirect()->route('admin.transport-routes.edit', $route)->with('status', 'Route created. Add stops below.');
    }

    public function edit(TransportRoute $transportRoute): View
    {
        $transportRoute->load(['routeStops.stop', 'stops']);

        return view('admin.transport-routes.form', $this->formData($transportRoute));
    }

    public function update(TransportRouteRequest $request, TransportRoute $transportRoute): RedirectResponse
    {
        $old = $transportRoute->only(['code', 'name_en', 'name_bn', 'direction', 'status']);
        $data = $request->validated();
        $data['monthly_fee_poisha'] = Money::toPoisha($data['monthly_fee'] ?? 0) ?: null;
        unset($data['monthly_fee']);

        $transportRoute->update($data);

        Audit::record('transport_route.update', $transportRoute, $old, $transportRoute->only(array_keys($old)), null);

        return redirect()->route('admin.transport-routes.edit', $transportRoute)->with('status', 'Route updated.');
    }

    public function destroy(TransportRoute $transportRoute): RedirectResponse
    {
        abort_if($transportRoute->allocations()->where('status', 'active')->exists(), 422, 'Cannot delete a route with active allocations.');

        $transportRoute->delete();

        Audit::record('transport_route.delete', $transportRoute, $transportRoute->only(['code']), null, null);

        return redirect()->route('admin.transport-routes.index')->with('status', 'Route deleted.');
    }

    public function storeStop(Request $request, TransportRoute $transportRoute): RedirectResponse
    {
        $data = $request->validate([
            'stop_id' => ['nullable', 'exists:transport_stops,id', 'required_without:stop_name_en'],
            'stop_name_en' => ['nullable', 'string', 'max:191', 'required_without:stop_id'],
            'stop_name_bn' => ['nullable', 'string', 'max:191'],
            'stop_address' => ['nullable', 'string', 'max:1000'],
            'sequence' => ['nullable', 'integer', 'min:0'],
            'pickup_time' => ['nullable', 'date_format:H:i'],
            'drop_time' => ['nullable', 'date_format:H:i'],
        ]);

        DB::transaction(function () use ($transportRoute, $data) {
            $stopId = $data['stop_id'] ?? TransportStop::create([
                'institution_id' => Institution::value('id'),
                'name_en' => $data['stop_name_en'],
                'name_bn' => $data['stop_name_bn'] ?? null,
                'address' => $data['stop_address'] ?? null,
            ])->id;

            $maxSeq = $transportRoute->routeStops()->max('sequence') ?? 0;
            TransportRouteStop::updateOrCreate(
                ['transport_route_id' => $transportRoute->id, 'transport_stop_id' => $stopId],
                [
                    'sequence' => $data['sequence'] ?? $maxSeq + 1,
                    'pickup_time' => $data['pickup_time'] ?? null,
                    'drop_time' => $data['drop_time'] ?? null,
                ]
            );
        });

        return back()->with('status', 'Stop added to route.');
    }

    public function updateStop(Request $request, TransportRoute $transportRoute, TransportRouteStop $routeStop): RedirectResponse
    {
        abort_unless($routeStop->transport_route_id === $transportRoute->id, 404);

        $data = $request->validate([
            'sequence' => ['nullable', 'integer', 'min:0'],
            'pickup_time' => ['nullable', 'date_format:H:i'],
            'drop_time' => ['nullable', 'date_format:H:i'],
        ]);

        $routeStop->update($data);

        return back()->with('status', 'Stop updated.');
    }

    public function destroyStop(TransportRoute $transportRoute, TransportRouteStop $routeStop): RedirectResponse
    {
        abort_unless($routeStop->transport_route_id === $transportRoute->id, 404);
        abort_if(
            \App\Models\StudentTransportAllocation::where('transport_route_id', $transportRoute->id)
                ->where('transport_stop_id', $routeStop->transport_stop_id)->where('status', 'active')->exists(),
            422, 'Cannot remove a stop that has active student allocations.'
        );

        $routeStop->delete();

        return back()->with('status', 'Stop removed from route.');
    }

    private function formData(?TransportRoute $route): array
    {
        return [
            'route' => $route,
            'campuses' => Campus::where('status', 'active')->orderBy('name_en')->get(),
            'stops' => TransportStop::orderBy('name_en')->get(),
            'existingStops' => $route ? $route->routeStops->keyBy('transport_stop_id') : collect(),
        ];
    }
}
