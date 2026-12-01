@extends('layouts.app')

@section('title', 'Goods Receipts — '.config('app.name'))
@section('page_heading', 'Goods Receipts')

@section('content')
<x-page-header>
    <x-slot name="heading">
        <h1 class="h4 mb-0">Goods Receipts</h1>
    </x-slot>
    <a href="{{ route('admin.purchase-orders.index') }}" class="btn btn-sm btn-outline-secondary">Purchase Orders</a>
</x-page-header>

<div class="card erp-card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small mb-1">Status</label>
                <select class="form-select form-select-sm" name="status">
                    <option value="">All</option>
                    @foreach (['posted' => 'Posted', 'cancelled' => 'Cancelled'] as $v => $l)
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
                <tr><th>Received on</th><th>PO</th><th>Supplier</th><th>Campus</th><th>Lines</th><th>Status</th><th>Received by</th><th>Notes</th></tr>
            </thead>
            <tbody>
                @forelse ($receipts as $gr)
                    <tr>
                        <td class="fw-semibold">{{ $gr->received_on?->format('d M Y') }}</td>
                        <td><code>{{ $gr->order?->po_no ?? '—' }}</code></td>
                        <td>{{ $gr->order?->supplier?->name ?? '—' }}</td>
                        <td>{{ $gr->campus?->name_en ?? $gr->order?->campus?->name_en ?? '—' }}</td>
                        <td>
                            @foreach (array_slice($gr->lines ?? [], 0, 3) as $line)
                                <div class="small">{{ \Illuminate\Support\Str::limit($line['description'] ?? '', 40) }} × {{ $line['qty'] ?? '' }}</div>
                            @endforeach
                            @if (count($gr->lines ?? []) > 3)<div class="small text-muted">+{{ count($gr->lines) - 3 }} more</div>@endif
                        </td>
                        <td><span class="badge bg-{{ $gr->status === 'posted' ? 'success' : 'secondary' }}">{{ ucfirst($gr->status) }}</span></td>
                        <td class="small text-muted">{{ $gr->receiver?->profile?->full_name_en ?? $gr->receiver?->email ?? '—' }}</td>
                        <td class="small text-muted">{{ \Illuminate\Support\Str::limit($gr->notes, 40) ?: '—' }}</td>
                    </tr>
                @empty
                    <x-table-empty :colspan="8">
                        No goods receipts yet — receive against a sent purchase order.
                    </x-table-empty>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($receipts->hasPages())
        <div class="card-body border-top">{{ $receipts->links() }}</div>
    @endif
</div>
@endsection
