@extends('layouts.app')

@section('title', 'Inventory Items — '.config('app.name'))

@section('content')
@php
    $canManage = auth()->user()->hasPermission('inventory.manage');
    $campusName = fn ($id) => $campuses->firstWhere('id', $id)?->name_en;
@endphp
<div class="row">
    <div class="col-lg-8">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h4 mb-0">Inventory — Items &amp; Stock</h1>
            @if ($canManage)
                <a href="{{ route('admin.inventory-items.create') }}" class="btn btn-sm btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">New item</a>
            @endif
        </div>

        @if ($lowStock->isNotEmpty())
            <div class="alert alert-warning py-2">
                <strong>Low stock:</strong>
                @foreach ($lowStock as $i)
                    <span class="badge bg-warning text-dark me-1">{{ $i->item_no }} — {{ $i->name_en }} ({{ \App\Services\StockService::totalOnHand($i) }}/{{ $i->min_stock }} {{ $i->unit }})</span>
                @endforeach
            </div>
        @endif

        <div class="card erp-card mb-3">
            <div class="card-body py-2">
                <form method="GET" class="row g-2 align-items-end">
                    <div class="col-md-5">
                        <label class="form-label small mb-1">Search</label>
                        <input type="text" class="form-control form-control-sm" name="q" value="{{ request('q') }}" placeholder="Item no, name…">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small mb-1">Category</label>
                        <select class="form-select form-select-sm" name="category">
                            <option value="">All</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat }}" @selected(request('category') === $cat)>{{ $cat }}</option>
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
                        <tr><th>Item</th><th>Category</th><th>Unit</th><th>On hand</th><th>Locations</th><th>Min</th><th>Cost</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                        @forelse ($items as $item)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $item->item_no }}</div>
                                    <div>{{ $item->name_en }}@if ($item->name_bn) <span class="text-muted small">({{ $item->name_bn }})</span>@endif</div>
                                </td>
                                <td>{{ $item->category ?? '—' }}</td>
                                <td>{{ $item->unit }}</td>
                                <td>
                                    <strong>{{ \App\Services\StockService::totalOnHand($item) }}</strong>
                                    @if ($item->min_stock !== null && \App\Services\StockService::totalOnHand($item) < (float) $item->min_stock)
                                        <span class="badge bg-warning text-dark">low</span>
                                    @endif
                                </td>
                                <td class="small">
                                    @foreach ($item->stocks as $s)
                                        <div>{{ $s->campus?->name_en ?? $s->location ?? 'Main' }}: {{ $s->qty_on_hand }}</div>
                                    @endforeach
                                </td>
                                <td>{{ $item->min_stock ?? '—' }}</td>
                                <td>{{ $item->unit_cost_poisha ? \App\Support\Money::format($item->unit_cost_poisha) : '—' }}</td>
                                <td><span class="badge bg-{{ $item->status === 'active' ? 'success' : 'secondary' }}">{{ $item->status }}</span></td>
                                <td class="text-end">
                                    @if ($canManage)
                                        <a href="{{ route('admin.inventory-items.edit', $item) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center text-muted py-4">No items found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($items->hasPages())
                <div class="card-body border-top">{{ $items->links() }}</div>
            @endif
        </div>

        @if ($canManage)
        <div class="row mt-3">
            <div class="col-lg-6">
                <div class="card erp-card">
                    <div class="card-body p-3">
                        <h2 class="h6 mb-2">Stock adjustment</h2>
                        <form method="POST" action="{{ route('admin.inventory-items.adjust') }}" class="row g-2">
                            @csrf
                            <div class="col-6">
                                <select class="form-select form-select-sm" name="inventory_item_id" required>
                                    <option value="">Item *</option>
                                    @foreach (\App\Models\InventoryItem::where('status', 'active')->orderBy('item_no')->get() as $it)
                                        <option value="{{ $it->id }}">{{ $it->item_no }} — {{ $it->name_en }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-3">
                                <select class="form-select form-select-sm" name="campus_id">
                                    <option value="">Campus</option>
                                    @foreach ($campuses as $c)
                                        <option value="{{ $c->id }}">{{ $c->name_en }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-3">
                                <input type="number" class="form-control form-control-sm" name="qty_change" placeholder="+/− qty" step="0.01" required>
                            </div>
                            <div class="col-6">
                                <input type="text" class="form-control form-control-sm" name="reason" placeholder="Reason *" required>
                            </div>
                            <div class="col-4">
                                <input type="date" class="form-control form-control-sm" name="adjusted_on" value="{{ now()->toDateString() }}">
                            </div>
                            <div class="col-2"><button class="btn btn-sm btn-outline-primary w-100">Adjust</button></div>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card erp-card">
                    <div class="card-body p-3">
                        <h2 class="h6 mb-2">Issue stock</h2>
                        <form method="POST" action="{{ route('admin.inventory-items.issue') }}" class="row g-2">
                            @csrf
                            <div class="col-6">
                                <select class="form-select form-select-sm" name="inventory_item_id" required>
                                    <option value="">Item *</option>
                                    @foreach (\App\Models\InventoryItem::where('status', 'active')->orderBy('item_no')->get() as $it)
                                        <option value="{{ $it->id }}">{{ $it->item_no }} — {{ $it->name_en }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-3">
                                <select class="form-select form-select-sm" name="campus_id">
                                    <option value="">Campus</option>
                                    @foreach ($campuses as $c)
                                        <option value="{{ $c->id }}">{{ $c->name_en }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-3">
                                <input type="number" class="form-control form-control-sm" name="qty" placeholder="Qty *" step="0.01" min="0.01" required>
                            </div>
                            <div class="col-6">
                                <input type="text" class="form-control form-control-sm" name="issued_to" placeholder="Issued to *" required>
                            </div>
                            <div class="col-4">
                                <input type="text" class="form-control form-control-sm" name="purpose" placeholder="Purpose">
                            </div>
                            <div class="col-2"><button class="btn btn-sm btn-outline-primary w-100">Issue</button></div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        @if ($openIssues->isNotEmpty())
        <div class="card erp-card mt-3">
            <div class="card-body p-3">
                <h2 class="h6 mb-2">Open issues — returns</h2>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Item</th><th>Issued to</th><th>Qty</th><th>Returned</th><th>On</th><th></th></tr></thead>
                        <tbody>
                            @foreach ($openIssues as $issue)
                                <tr>
                                    <td>{{ $issue->item?->item_no }} — {{ $issue->item?->name_en }}</td>
                                    <td>{{ $issue->issued_to }}</td>
                                    <td>{{ $issue->qty }} {{ $issue->item?->unit }}</td>
                                    <td>{{ $issue->returned_qty }}</td>
                                    <td>{{ $issue->issued_on?->format('d M Y') }}</td>
                                    <td class="text-end">
                                        <form method="POST" action="{{ route('admin.stock-issues.return', $issue) }}" class="d-flex gap-1 justify-content-end">
                                            @csrf
                                            <input type="number" class="form-control form-control-sm" name="qty" step="0.01" min="0.01" max="{{ (float) $issue->qty - (float) $issue->returned_qty }}" style="width:90px" required placeholder="Qty">
                                            <button class="btn btn-sm btn-outline-success">Return</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @endif
        @endif
    </div>
</div>
@endsection
