@extends('layouts.app')

@section('title', 'Vehicles — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Transport — Vehicles</h1>
    @if(auth()->user()->hasPermission('transport.manage'))
        <a href="{{ route('admin.vehicles.create') }}" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">New vehicle</a>
    @endif
</div>

<div class="card erp-card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small mb-1">Search</label>
                <input type="text" class="form-control form-control-sm" name="q" value="{{ request('q') }}" placeholder="Vehicle no., registration or model">
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1">Status</label>
                <select class="form-select form-select-sm" name="status">
                    <option value="">All</option>
                    @foreach (['active' => 'Active', 'inactive' => 'Inactive', 'maintenance' => 'Maintenance', 'retired' => 'Retired'] as $v => $l)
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
                <tr><th>Vehicle no.</th><th>Type</th><th>Capacity</th><th>Registration</th><th>Campus</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
                @forelse ($vehicles as $vehicle)
                    <tr>
                        <td class="fw-semibold">{{ $vehicle->vehicle_no }}@if($vehicle->make_model)<div class="small text-muted">{{ $vehicle->make_model }}</div>@endif</td>
                        <td>{{ ucfirst($vehicle->type) }}</td>
                        <td>{{ $vehicle->capacity ?? '—' }}</td>
                        <td>{{ $vehicle->registration_no ?? '—' }}</td>
                        <td>{{ $vehicle->campus?->name_en ?? '—' }}</td>
                        <td><span class="badge bg-{{ $vehicle->status === 'active' ? 'success' : ($vehicle->status === 'maintenance' ? 'warning' : 'secondary') }}">{{ $vehicle->status }}</span></td>
                        <td class="text-end">
                            @if(auth()->user()->hasPermission('transport.manage'))
                                <a href="{{ route('admin.vehicles.edit', $vehicle) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No vehicles found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($vehicles->hasPages())
        <div class="card-body border-top">{{ $vehicles->links() }}</div>
    @endif
</div>
@endsection
