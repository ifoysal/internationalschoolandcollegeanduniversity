@extends('layouts.app')

@section('title', 'Transport Routes — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Transport — Routes &amp; Stops</h1>
    @if(auth()->user()->hasPermission('transport.manage'))
        <a href="{{ route('admin.transport-routes.create') }}" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">New route</a>
    @endif
</div>

<div class="card erp-card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small mb-1">Search</label>
                <input type="text" class="form-control form-control-sm" name="q" value="{{ request('q') }}" placeholder="Code or name">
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
                <tr><th>Code</th><th>Name</th><th>Direction</th><th>Stops</th><th>Students</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
                @forelse ($routes as $route)
                    <tr>
                        <td class="fw-semibold">{{ $route->code }}</td>
                        <td>{{ $route->name_en }}@if($route->name_bn)<div class="small text-muted">{{ $route->name_bn }}</div>@endif</td>
                        <td>{{ ucfirst($route->direction) }}</td>
                        <td>{{ $route->stops->count() }}</td>
                        <td>{{ $route->allocations_count }}</td>
                        <td><span class="badge bg-{{ $route->status === 'active' ? 'success' : 'secondary' }}">{{ $route->status }}</span></td>
                        <td class="text-end">
                            @if(auth()->user()->hasPermission('transport.manage'))
                                <a href="{{ route('admin.transport-routes.edit', $route) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No routes found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($routes->hasPages())
        <div class="card-body border-top">{{ $routes->links() }}</div>
    @endif
</div>
@endsection
