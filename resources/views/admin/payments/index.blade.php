@extends('layouts.app')

@section('title', 'Payments — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Payments</h1>
    @if(auth()->user()->hasPermission('payments.manage'))
        <a href="{{ route('admin.payments.create') }}" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Record payment</a>
    @endif
</div>

<div class="card erp-card">
    <div class="card-body border-bottom">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label mb-1">Status</label>
                <select class="form-select" name="status">
                    <option value="">All</option>
                    @foreach (['initiated', 'pending', 'verified', 'failed', 'reversed'] as $s)
                        <option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto"><button class="btn btn-outline-secondary">Filter</button></div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>Receipt</th><th>Payer</th><th>Campus</th><th>Method</th><th>Amount</th><th>Allocated</th><th>Status</th><th>Received</th></tr>
            </thead>
            <tbody>
                @forelse ($payments as $p)
                    <tr>
                        <td><code>{{ $p->receipt_no }}</code></td>
                        <td>{{ $p->payer_name ?? '—' }}</td>
                        <td>{{ $p->campus?->name_en }}</td>
                        <td>{{ $p->method?->name_en ?? '—' }}</td>
                        <td class="fw-semibold">৳{{ number_format($p->amount_poisha / 100, 2) }}</td>
                        <td>৳{{ number_format($p->allocations->sum('amount_poisha') / 100, 2) }}</td>
                        <td><span class="badge {{ ['verified' => 'bg-success', 'pending' => 'bg-warning text-dark', 'initiated' => 'bg-info text-dark', 'failed' => 'bg-danger', 'reversed' => 'bg-dark'][$p->status] ?? 'bg-secondary' }}">{{ ucfirst($p->status) }}</span></td>
                        <td>{{ $p->received_at?->format('Y-m-d H:i') ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">No payments recorded.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($payments->hasPages())
        <div class="card-body border-top">{{ $payments->links() }}</div>
    @endif
</div>
@endsection
