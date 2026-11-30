@extends('layouts.app')

@section('title', 'Drivers — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Transport — Drivers</h1>
    @if(auth()->user()->hasPermission('transport.manage'))
        <a href="{{ route('admin.drivers.create') }}" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">New driver</a>
    @endif
</div>

<div class="card erp-card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small mb-1">Search</label>
                <input type="text" class="form-control form-control-sm" name="q" value="{{ request('q') }}" placeholder="Name, phone or license no.">
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1">Status</label>
                <select class="form-select form-select-sm" name="status">
                    <option value="">All</option>
                    @foreach (['active' => 'Active', 'inactive' => 'Inactive'] as $v => $l)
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
                <tr><th>Name</th><th>Phone</th><th>License no.</th><th>License expiry</th><th>Linked user</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
                @forelse ($drivers as $driver)
                    <tr>
                        <td class="fw-semibold">{{ $driver->displayName() }}@if($driver->name_bn)<div class="small text-muted">{{ $driver->name_bn }}</div>@endif</td>
                        <td>{{ $driver->phone ?? '—' }}</td>
                        <td>{{ $driver->license_no ?? '—' }}</td>
                        <td>{{ $driver->license_expiry_on?->format('d M Y') ?? '—' }}</td>
                        <td class="small">{{ $driver->user?->profile?->full_name_en ?? $driver->user?->email ?? '—' }}</td>
                        <td><span class="badge bg-{{ $driver->status === 'active' ? 'success' : 'secondary' }}">{{ $driver->status }}</span></td>
                        <td class="text-end">
                            @if(auth()->user()->hasPermission('transport.manage'))
                                <a href="{{ route('admin.drivers.edit', $driver) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No drivers found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($drivers->hasPages())
        <div class="card-body border-top">{{ $drivers->links() }}</div>
    @endif
</div>
@endsection
