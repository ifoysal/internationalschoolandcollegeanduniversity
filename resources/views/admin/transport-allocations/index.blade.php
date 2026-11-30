@extends('layouts.app')

@section('title', 'Transport Allocations — '.config('app.name'))

@section('content')
@php $canAssign = auth()->user()->hasPermission('transport.assign'); @endphp
<div class="row">
    <div class="col-lg-8">
        <h1 class="h4 mb-4">Transport — Student Allocations</h1>

        <div class="card erp-card mb-3">
            <div class="card-body py-2">
                <form method="GET" class="row g-2 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label small mb-1">Route</label>
                        <select class="form-select form-select-sm" name="route">
                            <option value="">All</option>
                            @foreach ($routes as $route)
                                <option value="{{ $route->id }}" @selected(request('route') === $route->id)>{{ $route->code }} — {{ $route->name_en }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small mb-1">Status</label>
                        <select class="form-select form-select-sm" name="status">
                            <option value="">All</option>
                            @foreach (['active' => 'Active', 'suspended' => 'Suspended', 'ended' => 'Ended'] as $v => $l)
                                <option value="{{ $v }}" @selected(request('status') === $v)>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2"><button class="btn btn-sm btn-outline-secondary w-100">Filter</button></div>
                </form>
            </div>
        </div>

        <div class="card erp-card">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr><th>Student</th><th>Route</th><th>Stop</th><th>Vehicle</th><th>From</th><th>Fee/mo</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                        @forelse ($allocations as $a)
                            <tr>
                                <td class="fw-semibold">{{ $a->student?->user?->profile?->full_name_en ?? $a->student?->student_no ?? '—' }}</td>
                                <td>{{ $a->route?->code }} — {{ $a->route?->name_en }}</td>
                                <td>{{ $a->stop?->name_en }}</td>
                                <td>{{ $a->vehicle?->vehicle_no ?? '—' }}</td>
                                <td>{{ $a->allocated_on?->format('d M Y') }}</td>
                                <td>{{ $a->monthly_fee_poisha ? \App\Support\Money::format($a->monthly_fee_poisha) : '—' }}</td>
                                <td><span class="badge bg-{{ $a->status === 'active' ? 'success' : ($a->status === 'suspended' ? 'warning' : 'secondary') }}">{{ $a->status }}</span></td>
                                <td class="text-end">
                                    @if ($canAssign)
                                        <form method="POST" action="{{ route('admin.transport-allocations.destroy', $a) }}" class="d-inline" onsubmit="return confirm('Remove this allocation?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger">Remove</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-4">No allocations found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($allocations->hasPages())
                <div class="card-body border-top">{{ $allocations->links() }}</div>
            @endif
        </div>
    </div>

    @if ($canAssign)
    <div class="col-lg-4">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h2 class="h6 mb-3">New allocation</h2>
                <form method="POST" action="{{ route('admin.transport-allocations.store') }}">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label">Student *</label>
                        <select class="form-select" name="student_id" required>
                            <option value="">— Select student —</option>
                            @foreach ($students as $student)
                                <option value="{{ $student->id }}">{{ $student->student_no }} — {{ $student->user?->profile?->full_name_en ?? '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Route *</label>
                        <select class="form-select" name="transport_route_id" id="alloc_route" required>
                            <option value="">— Select route —</option>
                            @foreach ($routes as $route)
                                <option value="{{ $route->id }}" data-stops='@json($route->stops->map(fn($s) => ["id" => $s->id, "name" => $s->name_en]))'>{{ $route->code }} — {{ $route->name_en }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Pickup stop *</label>
                        <select class="form-select" name="transport_stop_id" id="alloc_stop" required>
                            <option value="">— Select route first —</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Vehicle</label>
                        <select class="form-select" name="vehicle_id">
                            <option value="">— Unassigned —</option>
                            @foreach ($vehicles as $vehicle)
                                <option value="{{ $vehicle->id }}">{{ $vehicle->vehicle_no }} ({{ ucfirst($vehicle->type) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label">Allocated on *</label>
                            <input type="date" class="form-control" name="allocated_on" value="{{ now()->toDateString() }}" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Monthly fee (BDT)</label>
                            <input type="number" class="form-control" name="monthly_fee" min="0" step="0.01">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select class="form-select" name="status">
                            @foreach (['active' => 'Active', 'suspended' => 'Suspended', 'ended' => 'Ended'] as $v => $l)
                                <option value="{{ $v }}" @selected($v === 'active')>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button class="btn btn-primary btn-sm" style="background:var(--erp-teal);border-color:var(--erp-teal)">Allocate</button>
                </form>
            </div>
        </div>
    </div>
    @endif
</div>

<script>
(function () {
    const routeSelect = document.getElementById('alloc_route');
    const stopSelect = document.getElementById('alloc_stop');
    if (!routeSelect || !stopSelect) return;
    routeSelect.addEventListener('change', function () {
        const opt = this.selectedOptions[0];
        let stops = [];
        try { stops = JSON.parse(opt.dataset.stops || '[]'); } catch (e) {}
        stopSelect.innerHTML = '<option value="">— Select stop —</option>';
        stops.forEach(function (s) {
            const o = document.createElement('option');
            o.value = s.id; o.textContent = s.name;
            stopSelect.appendChild(o);
        });
    });
})();
</script>
@endsection
