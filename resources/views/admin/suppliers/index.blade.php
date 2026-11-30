@extends('layouts.app')

@section('title', 'Suppliers — '.config('app.name'))

@section('content')
@php $canManage = auth()->user()->hasPermission('inventory.manage'); @endphp
<div class="row">
    <div class="col-lg-8">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h4 mb-0">Suppliers</h1>
            @if ($canManage)
                <a href="{{ route('admin.suppliers.create') }}" class="btn btn-sm btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">New supplier</a>
            @endif
        </div>

        <div class="card erp-card mb-3">
            <div class="card-body py-2">
                <form method="GET" class="row g-2 align-items-end">
                    <div class="col-md-6">
                        <label class="form-label small mb-1">Search</label>
                        <input type="text" class="form-control form-control-sm" name="q" value="{{ request('q') }}" placeholder="Name, contact, phone, TIN…">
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
                        <tr><th>Name</th><th>Contact</th><th>Phone</th><th>TIN</th><th>POs</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                        @forelse ($suppliers as $supplier)
                            <tr>
                                <td class="fw-semibold">{{ $supplier->name }}</td>
                                <td>{{ $supplier->contact_person ?? '—' }}</td>
                                <td>{{ $supplier->phone ?? '—' }}</td>
                                <td>{{ $supplier->tin ?? '—' }}</td>
                                <td>{{ $supplier->purchase_orders_count }}</td>
                                <td><span class="badge bg-{{ $supplier->status === 'active' ? 'success' : 'secondary' }}">{{ $supplier->status }}</span></td>
                                <td class="text-end">
                                    @if ($canManage)
                                        <a href="{{ route('admin.suppliers.edit', $supplier) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">No suppliers found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($suppliers->hasPages())
                <div class="card-body border-top">{{ $suppliers->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
