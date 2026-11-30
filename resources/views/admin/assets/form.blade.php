@extends('layouts.app')

@section('title', ($asset && $asset->exists ? 'Edit' : 'New').' asset — '.config('app.name'))

@section('content')
@php $canManage = auth()->user()->hasPermission('inventory.manage'); @endphp
<div class="row">
    <div class="{{ $asset?->exists ? 'col-lg-5' : 'col-lg-8 mx-auto' }}">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h1 class="h5 mb-4">{{ $asset?->exists ? 'Edit asset' : 'New asset' }}</h1>

                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ $asset?->exists ? route('admin.assets.update', $asset) : route('admin.assets.store') }}">
                    @csrf
                    @if ($asset?->exists) @method('PUT') @endif

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Asset no. *</label>
                            <input type="text" class="form-control" name="asset_no" value="{{ old('asset_no', $asset?->asset_no) }}" required maxlength="40">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Category</label>
                            <select class="form-select" name="asset_category_id">
                                <option value="">— None —</option>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->id }}" @selected(old('asset_category_id', $asset?->asset_category_id) === $cat->id)>{{ $cat->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Campus</label>
                            <select class="form-select" name="campus_id">
                                <option value="">— None —</option>
                                @foreach ($campuses as $campus)
                                    <option value="{{ $campus->id }}" @selected(old('campus_id', $asset?->campus_id) === $campus->id)>{{ $campus->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Name (English) *</label>
                            <input type="text" class="form-control" name="name_en" value="{{ old('name_en', $asset?->name_en) }}" required maxlength="191">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Name (Bangla)</label>
                            <input type="text" class="form-control" name="name_bn" value="{{ old('name_bn', $asset?->name_bn) }}" maxlength="191">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Serial no.</label>
                            <input type="text" class="form-control" name="serial_no" value="{{ old('serial_no', $asset?->serial_no) }}" maxlength="120">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Purchase date</label>
                            <input type="date" class="form-control" name="purchase_date" value="{{ old('purchase_date', $asset?->purchase_date?->format('Y-m-d')) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Purchase price (BDT)</label>
                            <input type="number" class="form-control" name="purchase_price" value="{{ old('purchase_price', $asset?->purchase_price_poisha ? \App\Support\Money::fromPoisha($asset->purchase_price_poisha) : '') }}" min="0" step="0.01">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Warranty expiry</label>
                            <input type="date" class="form-control" name="warranty_expiry_on" value="{{ old('warranty_expiry_on', $asset?->warranty_expiry_on?->format('Y-m-d')) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Condition *</label>
                            <select class="form-select" name="condition" required>
                                @foreach (['new' => 'New', 'good' => 'Good', 'fair' => 'Fair', 'poor' => 'Poor'] as $v => $l)
                                    <option value="{{ $v }}" @selected(old('condition', $asset?->condition ?? 'good') === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status *</label>
                            <select class="form-select" name="status" required>
                                @foreach (['active' => 'Active', 'in_use' => 'In use', 'maintenance' => 'Maintenance', 'retired' => 'Retired', 'disposed' => 'Disposed'] as $v => $l)
                                    <option value="{{ $v }}" @selected(old('status', $asset?->status ?? 'active') === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Notes</label>
                            <textarea class="form-control" name="notes" rows="2" maxlength="2000">{{ old('notes', $asset?->notes) }}</textarea>
                        </div>
                    </div>

                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">{{ $asset?->exists ? 'Save changes' : 'Create asset' }}</button>
                        <a href="{{ route('admin.assets.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @if ($asset?->exists)
    <div class="col-lg-7">
        <div class="card erp-card mb-3">
            <div class="card-body">
                <h2 class="h6 mb-3">Assignments</h2>
                <table class="table table-sm align-middle mb-3">
                    <thead><tr><th>To</th><th>On</th><th>Expected</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        @forelse ($asset->assignments->sortByDesc('assigned_on') as $a)
                            <tr>
                                <td>{{ $a->assignee?->name_en ?? $a->student?->user?->profile?->full_name_en ?? '—' }}</td>
                                <td>{{ $a->assigned_on?->format('d M Y') }}</td>
                                <td>{{ $a->expected_return_on?->format('d M Y') ?? '—' }}</td>
                                <td><span class="badge bg-{{ $a->status === 'active' ? 'info' : 'secondary' }}">{{ $a->status }}</span></td>
                                <td class="text-end">
                                    @if ($canManage && $a->status === 'active')
                                        <form method="POST" action="{{ route('admin.assets.assignments.return', [$asset, $a]) }}">
                                            @csrf
                                            <button class="btn btn-sm btn-outline-success">Mark returned</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-muted">No assignments.</td></tr>
                        @endforelse
                    </tbody>
                </table>

                @if ($canManage && ! $asset->activeAssignment->isNotEmpty())
                <form method="POST" action="{{ route('admin.assets.assignments.store', $asset) }}" class="row g-2">
                    @csrf
                    <div class="col-md-5">
                        <select class="form-select form-select-sm" name="assignee_user_id" id="asg_user">
                            <option value="">— Staff user —</option>
                            @foreach ($users as $u)
                                <option value="{{ $u->id }}">{{ $u->name_en ?? $u->email }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-5">
                        <select class="form-select form-select-sm" name="student_id" id="asg_student">
                            <option value="">— Student —</option>
                            @foreach ($students as $s)
                                <option value="{{ $s->id }}">{{ $s->student_no }} — {{ $s->user?->profile?->full_name_en ?? '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2"><button class="btn btn-sm btn-outline-primary w-100">Assign</button></div>
                    <div class="col-md-4">
                        <input type="date" class="form-control form-control-sm" name="assigned_on" value="{{ now()->toDateString() }}" required>
                    </div>
                    <div class="col-md-4">
                        <input type="date" class="form-control form-control-sm" name="expected_return_on" title="Expected return">
                    </div>
                    <div class="col-md-4">
                        <input type="text" class="form-control form-control-sm" name="notes" placeholder="Notes">
                    </div>
                </form>
                @endif
            </div>
        </div>

        <div class="card erp-card">
            <div class="card-body">
                <h2 class="h6 mb-3">Maintenance log</h2>
                <table class="table table-sm align-middle mb-3">
                    <thead><tr><th>Date</th><th>Type</th><th>Description</th><th>Cost</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse ($asset->maintenances->sortByDesc('maintained_on') as $m)
                            <tr>
                                <td>{{ $m->maintained_on?->format('d M Y') }}</td>
                                <td>{{ ucfirst($m->type) }}</td>
                                <td>{{ $m->description }}@if ($m->vendor) <span class="text-muted small">({{ $m->vendor }})</span>@endif</td>
                                <td>{{ $m->cost_poisha ? \App\Support\Money::format($m->cost_poisha) : '—' }}</td>
                                <td><span class="badge bg-{{ $m->status === 'completed' ? 'success' : 'warning' }}">{{ $m->status }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-muted">No maintenance records.</td></tr>
                        @endforelse
                    </tbody>
                </table>

                @if ($canManage)
                <form method="POST" action="{{ route('admin.assets.maintenance.store', $asset) }}" class="row g-2">
                    @csrf
                    <div class="col-md-3">
                        <select class="form-select form-select-sm" name="type" required>
                            @foreach (['inspection' => 'Inspection', 'repair' => 'Repair', 'servicing' => 'Servicing'] as $v => $l)
                                <option value="{{ $v }}">{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-5"><input type="text" class="form-control form-control-sm" name="description" placeholder="Description *" required></div>
                    <div class="col-md-2"><input type="number" class="form-control form-control-sm" name="cost" placeholder="Cost BDT" min="0" step="0.01"></div>
                    <div class="col-md-2">
                        <select class="form-select form-select-sm" name="status" required>
                            <option value="completed">Completed</option>
                            <option value="open">Open</option>
                        </select>
                    </div>
                    <div class="col-md-3"><input type="date" class="form-control form-control-sm" name="maintained_on" value="{{ now()->toDateString() }}" required></div>
                    <div class="col-md-3"><input type="text" class="form-control form-control-sm" name="vendor" placeholder="Vendor"></div>
                    <div class="col-md-3"><input type="date" class="form-control form-control-sm" name="next_due_on" title="Next due"></div>
                    <div class="col-md-3"><button class="btn btn-sm btn-outline-primary w-100">Log</button></div>
                </form>
                @endif
            </div>
        </div>
    </div>
    @endif
</div>
@endsection
