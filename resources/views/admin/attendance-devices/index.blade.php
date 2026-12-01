@extends('layouts.app')

@section('title', 'Attendance devices — '.config('app.name'))

@section('content')
<x-page-header>
    <x-slot name="heading">
        <h1 class="h4 mb-0">Attendance devices</h1>
    </x-slot>
    <a href="{{ route('admin.attendance.index') }}" class="btn btn-outline-secondary">Student attendance</a>
</x-page-header>

@if (session('status'))
    <div class="alert alert-success py-2">{{ session('status') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
@endif

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card erp-card mb-3">
            <div class="card-header"><h2 class="h6 mb-0">Register device</h2></div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.attendance-devices.store') }}" class="row g-2 align-items-end">
                    @csrf
                    <div class="col-md-4">
                        <label class="form-label mb-1">Campus</label>
                        <select name="campus_id" class="form-select" required>
                            @foreach ($campuses as $c)
                                <option value="{{ $c->id }}">{{ $c->name_en }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label mb-1">Type</label>
                        <select name="device_type" class="form-select" required>
                            @foreach (['biometric' => 'Biometric', 'rfid' => 'RFID', 'manual' => 'Manual', 'api' => 'API', 'other' => 'Other'] as $v => $l)
                                <option value="{{ $v }}">{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label mb-1">Vendor</label>
                        <input type="text" name="vendor" class="form-control" maxlength="100">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label mb-1">Identifier</label>
                        <input type="text" name="identifier" class="form-control" maxlength="100">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label mb-1">Status</label>
                        <select name="status" class="form-select">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                    <div class="col-auto"><button class="btn btn-primary">Add</button></div>
                </form>
            </div>
        </div>

        <div class="card erp-card">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr><th>Campus</th><th>Type</th><th>Vendor</th><th>Identifier</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                        @forelse ($devices as $d)
                            <tr>
                                <td>{{ $d->campus?->name_en }}</td>
                                <td>{{ ucfirst($d->device_type) }}</td>
                                <td>{{ $d->vendor ?? '—' }}</td>
                                <td><code>{{ $d->identifier ?? '—' }}</code></td>
                                <td><span class="badge {{ $d->status === 'active' ? 'bg-success' : 'bg-secondary' }}">{{ ucfirst($d->status) }}</span></td>
                                <td class="text-end">
                                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#edit-{{ $d->id }}">Edit</button>
                                    <button class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#import-{{ $d->id }}">Import</button>
                                </td>
                            </tr>
                            <tr>
                                <td colspan="6" class="p-0">
                                    <div class="modal fade" id="edit-{{ $d->id }}" tabindex="-1">
                                        <div class="modal-dialog">
                                            <form class="modal-content" method="POST" action="{{ route('admin.attendance-devices.update', $d) }}">
                                                @csrf @method('PUT')
                                                <div class="modal-header"><h5 class="modal-title">Edit device</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                                <div class="modal-body row g-2">
                                                    <div class="col-6">
                                                        <label class="form-label">Type</label>
                                                        <select name="device_type" class="form-select" required>
                                                            @foreach (['biometric' => 'Biometric', 'rfid' => 'RFID', 'manual' => 'Manual', 'api' => 'API', 'other' => 'Other'] as $v => $l)
                                                                <option value="{{ $v }}" @selected($d->device_type === $v)>{{ $l }}</option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                    <div class="col-6">
                                                        <label class="form-label">Status</label>
                                                        <select name="status" class="form-select">
                                                            <option value="active" @selected($d->status === 'active')>Active</option>
                                                            <option value="inactive" @selected($d->status === 'inactive')>Inactive</option>
                                                        </select>
                                                    </div>
                                                    <div class="col-6">
                                                        <label class="form-label">Vendor</label>
                                                        <input type="text" name="vendor" class="form-control" value="{{ $d->vendor }}" maxlength="100">
                                                    </div>
                                                    <div class="col-6">
                                                        <label class="form-label">Identifier</label>
                                                        <input type="text" name="identifier" class="form-control" value="{{ $d->identifier }}" maxlength="100">
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                                    <button class="btn btn-primary">Save</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                    <div class="modal fade" id="import-{{ $d->id }}" tabindex="-1">
                                        <div class="modal-dialog modal-lg">
                                            <form class="modal-content" method="POST" action="{{ route('admin.attendance-devices.import', $d) }}">
                                                @csrf
                                                <div class="modal-header"><h5 class="modal-title">Import punches — {{ $d->campus?->name_en }}</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                                <div class="modal-body">
                                                    <p class="small text-muted">CSV, one row per line:<br>
                                                    <code>employee_no,date,in_at,out_at,status</code><br>
                                                    e.g. <code>E001,2026-03-01,09:00,17:00,present</code> — only employee_no and date are required.</p>
                                                    <textarea name="payload" class="form-control font-monospace" rows="8" required placeholder="E001,2026-03-01,09:00,17:00,present"></textarea>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                                    <button class="btn btn-warning">Import</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <x-table-empty :colspan="6">
                                No attendance devices registered.
                            </x-table-empty>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card erp-card">
            <div class="card-header"><h2 class="h6 mb-0">Recent imports</h2></div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>When</th><th>Device</th><th>Rows</th><th>Status</th><th>By</th></tr></thead>
                    <tbody>
                        @forelse ($logs as $log)
                            <tr>
                                <td>{{ $log->created_at->format('Y-m-d H:i') }}</td>
                                <td>{{ $log->device?->identifier ?? $log->device?->device_type ?? '—' }}</td>
                                <td>{{ $log->rows_count }}</td>
                                <td><span class="badge {{ $log->status === 'processed' ? 'bg-success' : 'bg-warning text-dark' }}">{{ ucfirst($log->status) }}</span></td>
                                <td>{{ $log->importedBy?->email ?? '—' }}</td>
                            </tr>
                        @empty
                            <x-table-empty :colspan="5">
                                No imports yet.
                            </x-table-empty>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
