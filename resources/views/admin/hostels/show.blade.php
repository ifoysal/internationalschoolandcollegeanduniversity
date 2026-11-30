@extends('layouts.app')

@section('title', $hostel->name_en.' — '.config('app.name'))
@section('page_heading', $hostel->name_en)

@section('content')
@php
    $canManage = auth()->user()->hasPermission('hostel.manage');
    $occupancy = $totalBeds > 0 ? round($occupiedBeds / $totalBeds * 100) : 0;
@endphp

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <a href="{{ route('admin.hostels.index') }}" class="small text-muted text-decoration-none">&larr; {{ __('portal.nav.hostels') }}</a>
        <h1 class="h4 mb-1 mt-1">{{ $hostel->name_en }} <code class="fs-6">{{ $hostel->code }}</code></h1>
        <div class="text-muted small">
            {{ ucfirst($hostel->type) }}@if ($hostel->name_bn) · {{ $hostel->name_bn }}@endif
            @if ($hostel->campus) · {{ $hostel->campus->name_en }}@endif
        </div>
    </div>
    <div class="d-flex gap-2">
        <span class="badge {{ $hostel->status === 'active' ? 'bg-success' : 'bg-secondary' }} align-self-center">{{ ucfirst($hostel->status) }}</span>
        @if ($canManage)
            <a href="{{ route('admin.hostels.edit', $hostel) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
        @endif
    </div>
</div>

@if ($hostel->warden_name || $hostel->warden_phone || $hostel->address)
<div class="card erp-card mb-4">
    <div class="card-body py-3 small">
        @if ($hostel->warden_name)<span class="me-3"><strong>Warden:</strong> {{ $hostel->warden_name }} {{ $hostel->warden_phone }}</span>@endif
        @if ($hostel->address)<span class="text-muted">{{ $hostel->address }}</span>@endif
    </div>
</div>
@endif

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card erp-card"><div class="card-body py-3">
            <div class="text-muted small text-uppercase">Total beds</div>
            <div class="h4 mb-0">{{ $totalBeds }}</div>
        </div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card erp-card"><div class="card-body py-3">
            <div class="text-muted small text-uppercase">Occupied</div>
            <div class="h4 mb-0">{{ $occupiedBeds }}</div>
        </div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card erp-card"><div class="card-body py-3">
            <div class="text-muted small text-uppercase">Available</div>
            <div class="h4 mb-0">{{ $totalBeds - $occupiedBeds }}</div>
        </div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card erp-card"><div class="card-body py-3">
            <div class="text-muted small text-uppercase">Occupancy</div>
            <div class="h4 mb-0">{{ $occupancy }}%</div>
        </div></div>
    </div>
</div>

@if ($canManage)
<div class="card erp-card mb-4">
    <div class="card-body">
        <h2 class="h6 mb-3">Add building</h2>
        <form method="POST" action="{{ route('admin.hostels.buildings.store', $hostel) }}" class="row g-2 align-items-end">
            @csrf
            <div class="col-md-2"><input type="text" name="code" class="form-control form-control-sm" placeholder="Code *" required maxlength="30"></div>
            <div class="col-md-3"><input type="text" name="name_en" class="form-control form-control-sm" placeholder="Name (English) *" required maxlength="120"></div>
            <div class="col-md-3"><input type="text" name="name_bn" class="form-control form-control-sm" placeholder="Name (বাংলা)" maxlength="120"></div>
            <div class="col-md-2"><input type="number" name="floors" class="form-control form-control-sm" placeholder="Floors" min="1"></div>
            <div class="col-md-2"><button class="btn btn-sm btn-primary w-100" style="background:var(--erp-teal);border-color:var(--erp-teal)">Add</button></div>
        </form>
    </div>
</div>
@endif

@forelse ($hostel->buildings as $building)
<div class="card erp-card mb-4">
    <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
        <div>
            <span class="fw-semibold">{{ $building->name_en }}</span>
            <code class="ms-2">{{ $building->code }}</code>
            @if ($building->floors)<span class="text-muted small ms-2">{{ $building->floors }} floors</span>@endif
        </div>
        <span class="badge bg-secondary">{{ $building->rooms->count() }} rooms</span>
    </div>
    <div class="card-body">
        @forelse ($building->rooms as $room)
        <div class="border rounded p-3 mb-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <div>
                    <span class="fw-semibold">Room {{ $room->room_no }}</span>
                    <span class="badge bg-light text-dark border ms-2">{{ ucfirst($room->type) }}</span>
                    <span class="text-muted small ms-2">cap. {{ $room->capacity }}</span>
                    @if ($room->monthly_fee_poisha)<span class="text-muted small ms-2">{{ \App\Support\Money::format($room->monthly_fee_poisha) }}/mo</span>@endif
                </div>
                <span class="badge {{ $room->status === 'active' ? 'bg-success' : 'bg-secondary' }}">{{ ucfirst($room->status) }}</span>
            </div>
            <div class="d-flex flex-wrap gap-2 mb-2">
                @forelse ($room->beds as $bed)
                    @php $alloc = $bed->activeAllocation; @endphp
                    <span class="badge rounded-pill {{ $alloc ? 'bg-danger-subtle text-danger border' : 'bg-success-subtle text-success border' }}"
                          @if ($alloc) title="{{ $alloc->student?->user?->profile?->full_name_en ?? $alloc->student?->student_no }}" @endif>
                        {{ $bed->bed_no }}{{ $alloc ? ' · '.($alloc->student?->user?->profile?->full_name_en ?? $alloc->student?->student_no) : '' }}
                    </span>
                @empty
                    <span class="text-muted small">No beds yet.</span>
                @endforelse
            </div>
            @if ($canManage)
            <form method="POST" action="{{ route('admin.hostels.beds.store', $hostel) }}" class="d-flex gap-2 mt-2">
                @csrf
                <input type="hidden" name="hostel_room_id" value="{{ $room->id }}">
                <input type="text" name="bed_no" class="form-control form-control-sm" style="max-width:10rem" placeholder="Bed no *" required maxlength="20">
                <input type="number" name="monthly_fee" class="form-control form-control-sm" style="max-width:10rem" placeholder="Fee/mo (BDT)" min="0" step="0.01">
                <button class="btn btn-sm btn-outline-secondary">+ Bed</button>
            </form>
            @endif
        </div>
        @empty
            <p class="text-muted small mb-0">No rooms in this building.</p>
        @endforelse

        @if ($canManage)
        <form method="POST" action="{{ route('admin.hostels.rooms.store', $hostel) }}" class="row g-2 align-items-end border-top pt-3">
            @csrf
            <input type="hidden" name="hostel_building_id" value="{{ $building->id }}">
            <div class="col-md-2"><input type="text" name="room_no" class="form-control form-control-sm" placeholder="Room no *" required maxlength="30"></div>
            <div class="col-md-2">
                <select name="type" class="form-select form-select-sm" required>
                    @foreach (['single' => 'Single', 'shared' => 'Shared', 'dormitory' => 'Dormitory'] as $v => $l)
                        <option value="{{ $v }}">{{ $l }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2"><input type="number" name="capacity" class="form-control form-control-sm" placeholder="Capacity *" min="1" max="20" required></div>
            <div class="col-md-3"><input type="number" name="monthly_fee" class="form-control form-control-sm" placeholder="Monthly fee (BDT)" min="0" step="0.01"></div>
            <div class="col-md-3"><button class="btn btn-sm btn-outline-primary w-100">+ Room</button></div>
        </form>
        @endif
    </div>
</div>
@empty
<div class="card erp-card"><div class="card-body text-center text-muted py-5">No buildings yet.{{ $canManage ? ' Add one above.' : '' }}</div></div>
@endforelse
@endsection
