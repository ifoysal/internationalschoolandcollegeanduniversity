@extends('layouts.app')

@section('title', 'Assets — '.config('app.name'))

@section('content')
@php $canManage = auth()->user()->hasPermission('inventory.manage'); @endphp
<div class="row">
    <div class="col-lg-8">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h4 mb-0">Assets</h1>
            @if ($canManage)
                <a href="{{ route('admin.assets.create') }}" class="btn btn-sm btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">New asset</a>
            @endif
        </div>

        <div class="card erp-card mb-3">
            <div class="card-body py-2">
                <form method="GET" class="row g-2 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label small mb-1">Search</label>
                        <input type="text" class="form-control form-control-sm" name="q" value="{{ request('q') }}" placeholder="Asset no, name, serial…">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small mb-1">Category</label>
                        <select class="form-select form-select-sm" name="category">
                            <option value="">All</option>
                            @foreach ($allCategories as $cat)
                                <option value="{{ $cat->id }}" @selected(request('category') === $cat->id)>{{ $cat->name_en }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small mb-1">Status</label>
                        <select class="form-select form-select-sm" name="status">
                            <option value="">All</option>
                            @foreach (['active' => 'Active', 'in_use' => 'In use', 'maintenance' => 'Maintenance', 'retired' => 'Retired', 'disposed' => 'Disposed'] as $v => $l)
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
                        <tr><th>Asset</th><th>Category</th><th>Campus</th><th>Assigned to</th><th>Condition</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                        @forelse ($assets as $asset)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $asset->asset_no }}</div>
                                    <div>{{ $asset->name_en }}</div>
                                    @if ($asset->serial_no)<div class="text-muted small">S/N: {{ $asset->serial_no }}</div>@endif
                                </td>
                                <td>{{ $asset->category?->name_en ?? '—' }}</td>
                                <td>{{ $asset->campus?->name_en ?? '—' }}</td>
                                <td>
                                    @if ($asset->activeAssignment->first())
                                        @php $a = $asset->activeAssignment->first(); @endphp
                                        {{ $a->assignee?->name_en ?? $a->student?->user?->profile?->full_name_en ?? '—' }}
                                    @else — @endif
                                </td>
                                <td><span class="badge bg-secondary">{{ ucfirst($asset->condition) }}</span></td>
                                <td><span class="badge bg-{{ $asset->status === 'active' ? 'success' : ($asset->status === 'in_use' ? 'info' : ($asset->status === 'maintenance' ? 'warning' : 'secondary')) }}">{{ str_replace('_', ' ', ucfirst($asset->status)) }}</span></td>
                                <td class="text-end">
                                    @if ($canManage)
                                        <a href="{{ route('admin.assets.edit', $asset) }}" class="btn btn-sm btn-outline-primary">Manage</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">No assets found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($assets->hasPages())
                <div class="card-body border-top">{{ $assets->links() }}</div>
            @endif
        </div>

        @if ($canManage)
        <div class="card erp-card mt-3">
            <div class="card-body p-3">
                <h2 class="h6 mb-2">Categories</h2>
                <form method="POST" action="{{ route('admin.asset-categories.store') }}" class="row g-2 mb-2">
                    @csrf
                    <div class="col-md-3"><input type="text" class="form-control form-control-sm" name="name_en" placeholder="Name (EN) *" required></div>
                    <div class="col-md-3"><input type="text" class="form-control form-control-sm" name="name_bn" placeholder="Name (BN)"></div>
                    <div class="col-md-4">
                        <select class="form-select form-select-sm" name="parent_id">
                            <option value="">— Top level —</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name_en }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2"><button class="btn btn-sm btn-outline-primary w-100">Add</button></div>
                </form>
                <div class="d-flex flex-wrap gap-2">
                    @foreach ($allCategories as $cat)
                        <span class="badge bg-light text-dark border">
                            {{ $cat->parent?->name_en ? $cat->parent->name_en.' / ' : '' }}{{ $cat->name_en }}
                            <form method="POST" action="{{ route('admin.asset-categories.destroy', $cat) }}" class="d-inline" onsubmit="return confirm('Remove category?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-link btn-sm p-0 text-danger">&times;</button>
                            </form>
                        </span>
                    @endforeach
                </div>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection
