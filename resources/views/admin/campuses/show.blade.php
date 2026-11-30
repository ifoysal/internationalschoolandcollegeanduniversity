@extends('layouts.app')

@section('title', $campus->name_en.' — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 mb-0">{{ $campus->name_en }} <code class="fs-6">{{ $campus->code }}</code></h1>
        <p class="text-muted mb-0">{{ ucfirst($campus->type) }} · {{ $campus->status }}</p>
    </div>
    <div class="d-flex gap-2">
        @can('update', $campus)
            <a href="{{ route('admin.campuses.edit', $campus) }}" class="btn btn-outline-secondary">Edit</a>
        @endcan
        <a href="{{ route('admin.campuses.index') }}" class="btn btn-outline-primary">All campuses</a>
    </div>
</div>

@if (session('status'))
    <div class="alert alert-success py-2">{{ session('status') }}</div>
@endif

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card erp-card">
            <div class="card-body">
                <h2 class="h6 text-muted">Details</h2>
                <ul class="list-unstyled mb-0">
                    <li><strong>Bangla name:</strong> {{ $campus->name_bn ?? '—' }}</li>
                    <li><strong>Phone:</strong> {{ $campus->phone ?? '—' }}</li>
                    <li><strong>Address:</strong> {{ $campus->address ?? '—' }}</li>
                    <li><strong>Principal:</strong> {{ $campus->principal?->profile?->full_name_en ?? '—' }}</li>
                </ul>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card erp-card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h6 mb-0">Buildings &amp; rooms</h2>
                    @can('manage', $campus)
                    <button class="btn btn-sm btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)"
                            data-bs-toggle="modal" data-bs-target="#addBuildingModal">+ Building</button>
                    @endcan
                </div>

                @forelse ($campus->buildings as $building)
                    <div class="border rounded p-3 mb-3">
                        <div class="d-flex justify-content-between">
                            <strong>{{ $building->name }} <code>{{ $building->code }}</code></strong>
                            @can('manage', $campus)
                            <button class="btn btn-sm btn-outline-primary"
                                    data-bs-toggle="modal"
                                    data-bs-target="#addRoomModal"
                                    data-building-id="{{ $building->id }}">+ Room</button>
                            @endcan
                        </div>
                        <ul class="list-unstyled mt-2 mb-0 small">
                            @forelse ($building->rooms as $room)
                                <li class="py-1">
                                    Room {{ $room->room_no }} · Floor {{ $room->floor_no }} ·
                                    {{ ucfirst($room->type) }} · Cap. {{ $room->capacity }}
                                </li>
                            @empty
                                <li class="text-muted">No rooms yet.</li>
                            @endforelse
                        </ul>
                    </div>
                @empty
                    <p class="text-muted mb-0">No buildings yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>

@can('manage', $campus)
<div class="modal fade" id="addBuildingModal" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="POST" action="{{ route('admin.campuses.buildings.store', $campus) }}">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Add building</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Name *</label>
                    <input type="text" name="name" class="form-control" required maxlength="191">
                </div>
                <div class="mb-3">
                    <label class="form-label">Code *</label>
                    <input type="text" name="code" class="form-control" required maxlength="30">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Add</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="addRoomModal" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="POST" action="{{ route('admin.campuses.rooms.store', $campus) }}">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Add room</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Building *</label>
                    <select name="building_id" id="roomBuilding" class="form-select" required>
                        @foreach ($campus->buildings as $building)
                            <option value="{{ $building->id }}">{{ $building->name }} ({{ $building->code }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label">Room no. *</label>
                        <input type="text" name="room_no" class="form-control" required maxlength="30">
                    </div>
                    <div class="col-6">
                        <label class="form-label">Floor</label>
                        <input type="number" name="floor_no" class="form-control" min="0" max="200" value="0">
                    </div>
                    <div class="col-6">
                        <label class="form-label">Type *</label>
                        <select name="type" class="form-select" required>
                            @foreach (['classroom' => 'Classroom', 'lab' => 'Lab', 'hall' => 'Hall', 'office' => 'Office', 'other' => 'Other'] as $v => $l)
                                <option value="{{ $v }}">{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label">Capacity</label>
                        <input type="number" name="capacity" class="form-control" min="0" max="10000" value="0">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Add</button>
            </div>
        </form>
    </div>
</div>
<script>
    document.querySelectorAll('[data-bs-target="#addRoomModal"]').forEach(btn => {
        btn.addEventListener('click', () => {
            document.getElementById('roomBuilding').value = btn.dataset.buildingId;
        });
    });
</script>
@endcan
@endsection
