@extends('layouts.app')

@section('title', 'Purchase Orders — '.config('app.name'))
@section('page_heading', 'Purchase Orders')

@section('content')
@php $canPurchase = auth()->user()->hasPermission('inventory.purchase'); @endphp
<div class="row">
    <div class="col-lg-8">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h4 mb-0">Purchase Orders</h1>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.purchase-requests.index') }}" class="btn btn-sm btn-outline-secondary">Requests</a>
                <a href="{{ route('admin.goods-receipts.index') }}" class="btn btn-sm btn-outline-secondary">Receipts</a>
                @if ($canPurchase)
                    <a href="{{ route('admin.purchase-orders.create') }}" class="btn btn-sm btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">New PO</a>
                @endif
            </div>
        </div>

        <div class="card erp-card mb-3">
            <div class="card-body py-2">
                <form method="GET" class="row g-2 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label small mb-1">Status</label>
                        <select class="form-select form-select-sm" name="status">
                            <option value="">All</option>
                            @foreach (['draft' => 'Draft', 'sent' => 'Sent', 'partial' => 'Partial', 'received' => 'Received', 'cancelled' => 'Cancelled'] as $v => $l)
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
                        <tr><th>PO #</th><th>Supplier</th><th>Campus</th><th>Order date</th><th>Items</th><th>Total</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                        @forelse ($orders as $o)
                            @php
                                $statusBadge = ['draft' => 'secondary', 'sent' => 'primary', 'partial' => 'warning', 'received' => 'success', 'cancelled' => 'danger'][$o->status] ?? 'secondary';
                            @endphp
                            <tr>
                                <td class="fw-semibold"><code>{{ $o->po_no }}</code>@if ($o->request)<div class="small text-muted">{{ $o->request->pr_no }}</div>@endif</td>
                                <td>{{ $o->supplier?->name ?? '—' }}</td>
                                <td>{{ $o->campus?->name_en ?? '—' }}</td>
                                <td>{{ $o->order_date?->format('d M Y') }}</td>
                                <td>{{ $o->items->count() }} line(s)</td>
                                <td class="fw-semibold">{{ \App\Support\Money::format($o->total_poisha) }}</td>
                                <td><span class="badge bg-{{ $statusBadge }}">{{ ucfirst($o->status) }}</span></td>
                                <td class="text-end">
                                    <a href="{{ route('admin.purchase-orders.edit', $o) }}" class="btn btn-sm btn-outline-primary">{{ in_array($o->status, ['sent', 'partial', 'received']) ? 'View / Receive' : 'Edit' }}</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-4">No purchase orders.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($orders->hasPages())
                <div class="card-body border-top">{{ $orders->links() }}</div>
            @endif
        </div>
    </div>

    @if ($canPurchase && $approvedRequests->isNotEmpty())
    <div class="col-lg-4">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h2 class="h6 mb-3">Approved requests</h2>
                <p class="small text-muted">Convert an approved purchase request into a PO.</p>
                <ul class="list-group list-group-flush">
                    @foreach ($approvedRequests as $pr)
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <div>
                                <div class="fw-semibold small"><code>{{ $pr->pr_no }}</code></div>
                                <div class="small text-muted">{{ $pr->campus?->name_en ?? 'Institution' }} · {{ count($pr->items ?? []) }} item(s)</div>
                            </div>
                            <a href="{{ route('admin.purchase-orders.create', ['pr' => $pr->id]) }}" class="btn btn-sm btn-outline-primary">Create PO</a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
    @endif
</div>
@endsection
