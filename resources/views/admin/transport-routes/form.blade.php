@extends('layouts.app')

@section('title', ($route ? 'Edit' : 'New').' transport route — '.config('app.name'))

@section('content')
@php $canManage = auth()->user()->hasPermission('transport.manage'); @endphp
<div class="row">
    <div class="col-lg-7">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h1 class="h5 mb-4">{{ $route ? 'Edit route' : 'New route' }}</h1>

                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ $route ? route('admin.transport-routes.update', $route) : route('admin.transport-routes.store') }}">
                    @csrf
                    @if ($route) @method('PUT') @endif

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Code *</label>
                            <input type="text" class="form-control" name="code" value="{{ old('code', $route?->code) }}" required maxlength="30">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Name (English) *</label>
                            <input type="text" class="form-control" name="name_en" value="{{ old('name_en', $route?->name_en) }}" required maxlength="191">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Name (Bangla)</label>
                            <input type="text" class="form-control" name="name_bn" value="{{ old('name_bn', $route?->name_bn) }}" maxlength="191">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Direction *</label>
                            <select class="form-select" name="direction" required>
                                @foreach (['both' => 'Pickup & drop', 'pickup' => 'Pickup only', 'drop' => 'Drop only'] as $v => $l)
                                    <option value="{{ $v }}" @selected(old('direction', $route?->direction ?? 'both') === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Distance (km)</label>
                            <input type="number" class="form-control" name="distance_km" value="{{ old('distance_km', $route?->distance_km) }}" min="0" step="0.01">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Monthly fee (BDT)</label>
                            <input type="number" class="form-control" name="monthly_fee" value="{{ old('monthly_fee', \App\Support\Money::fromPoisha($route?->monthly_fee_poisha)) }}" min="0" step="0.01">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Campus</label>
                            <select class="form-select" name="campus_id">
                                <option value="">— None —</option>
                                @foreach ($campuses as $campus)
                                    <option value="{{ $campus->id }}" @selected(old('campus_id', $route?->campus_id) === $campus->id)>{{ $campus->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Status *</label>
                            <select class="form-select" name="status" required>
                                @foreach (['active' => 'Active', 'inactive' => 'Inactive'] as $v => $l)
                                    <option value="{{ $v }}" @selected(old('status', $route?->status ?? 'active') === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">{{ $route ? 'Save changes' : 'Create route' }}</button>
                        <a href="{{ route('admin.transport-routes.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @if ($route)
    <div class="col-lg-5">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h2 class="h6 mb-3">Route stops ({{ $route->routeStops->count() }})</h2>
                <div class="table-responsive mb-3">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>#</th><th>Stop</th><th>Pickup</th><th>Drop</th><th></th></tr></thead>
                        <tbody>
                            @forelse ($route->routeStops as $rs)
                                <tr>
                                    <td>{{ $rs->sequence }}</td>
                                    <td>{{ $rs->stop?->name_en }}@if($rs->stop?->name_bn)<div class="small text-muted">{{ $rs->stop->name_bn }}</div>@endif</td>
                                    <td class="small">{{ $rs->pickup_time ? \Illuminate\Support\Carbon::parse($rs->pickup_time)->format('H:i') : '—' }}</td>
                                    <td class="small">{{ $rs->drop_time ? \Illuminate\Support\Carbon::parse($rs->drop_time)->format('H:i') : '—' }}</td>
                                    <td class="text-end">
                                        @if ($canManage)
                                            <form method="POST" action="{{ route('admin.transport-routes.stops.destroy', [$route, $rs]) }}" class="d-inline" onsubmit="return confirm('Remove this stop?')">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger">Remove</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-3">No stops yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($canManage)
                <form method="POST" action="{{ route('admin.transport-routes.stops.store', $route) }}" class="border-top pt-3">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label small mb-1">Existing stop</label>
                        <select class="form-select form-select-sm" name="stop_id">
                            <option value="">— or create new below —</option>
                            @foreach ($stops as $stop)
                                <option value="{{ $stop->id }}" @selected(old('stop_id') === $stop->id)>{{ $stop->name_en }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6"><input type="text" class="form-control form-control-sm" name="stop_name_en" placeholder="New stop name (EN)" value="{{ old('stop_name_en') }}"></div>
                        <div class="col-6"><input type="text" class="form-control form-control-sm" name="stop_name_bn" placeholder="New stop name (BN)" value="{{ old('stop_name_bn') }}"></div>
                    </div>
                    <div class="row g-2">
                        <div class="col-3"><input type="text" class="form-control form-control-sm" name="pickup_time" placeholder="Pickup HH:MM" value="{{ old('pickup_time') }}"></div>
                        <div class="col-3"><input type="text" class="form-control form-control-sm" name="drop_time" placeholder="Drop HH:MM" value="{{ old('drop_time') }}"></div>
                        <div class="col-4"><input type="number" class="form-control form-control-sm" name="sequence" placeholder="Sequence" min="0" value="{{ old('sequence') }}"></div>
                        <div class="col-2"><button class="btn btn-sm btn-primary w-100" style="background:var(--erp-teal);border-color:var(--erp-teal)">Add</button></div>
                    </div>
                </form>
                @endif
            </div>
        </div>
    </div>
    @endif
</div>
@endsection
