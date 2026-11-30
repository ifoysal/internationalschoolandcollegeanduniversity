@extends('layouts.app')

@section('title', 'Refunds — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Refunds</h1>
    <a href="{{ route('admin.payments.index') }}" class="btn btn-outline-secondary btn-sm">Payments</a>
</div>

@if (session('status'))
    <div class="alert alert-success py-2">{{ session('status') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
@endif

@php $canRefund = auth()->user()->hasPermission('payments.refund'); @endphp

<div class="card erp-card mb-3">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>Receipt</th><th>Campus</th><th>Method</th><th class="text-end">Refund</th><th>Reason</th><th>Requested by</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
                @forelse ($refunds as $r)
                    <tr>
                        <td><code>{{ $r->payment?->receipt_no }}</code></td>
                        <td>{{ $r->payment?->campus?->name_en }}</td>
                        <td>{{ $r->payment?->method?->name_en ?? '—' }}</td>
                        <td class="fw-semibold">৳{{ number_format($r->amount_poisha / 100, 2) }}</td>
                        <td class="small">{{ $r->reason ?? '—' }}</td>
                        <td>{{ $r->requester?->name_en ?? '—' }}</td>
                        <td><span class="badge {{ ['requested' => 'bg-warning text-dark', 'approved' => 'bg-primary', 'processed' => 'bg-success', 'rejected' => 'bg-danger'][$r->status] ?? 'bg-secondary' }}">{{ ucfirst($r->status) }}</span></td>
                        <td class="text-end">
                            @if($canRefund)
                                @if($r->status === 'requested')
                                    <form method="POST" action="{{ route('admin.refunds.decide', $r) }}" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="decision" value="approved">
                                        <button class="btn btn-sm btn-outline-success">Approve</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.refunds.decide', $r) }}" class="d-inline" onsubmit="return confirm('Reject refund?')">
                                        @csrf
                                        <input type="hidden" name="decision" value="rejected">
                                        <button class="btn btn-sm btn-outline-danger">Reject</button>
                                    </form>
                                @elseif($r->status === 'approved')
                                    <form method="POST" action="{{ route('admin.refunds.process', $r) }}" class="d-inline" onsubmit="return confirm('Process refund and post journal?')">
                                        @csrf
                                        <button class="btn btn-sm btn-success">Process</button>
                                    </form>
                                @endif
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">No refunds.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($refunds->hasPages())
        <div class="card-body border-top">{{ $refunds->links() }}</div>
    @endif
</div>

@if($canRefund)
    <div class="card erp-card">
        <div class="card-header"><h2 class="h6 mb-0">Request refund</h2></div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.refunds.store') }}" class="row g-2 align-items-end">
                @csrf
                <div class="col-md-4">
                    <label class="form-label mb-1">Payment</label>
                    <select name="payment_id" class="form-select" required>
                        <option value="">Select verified payment…</option>
                        @foreach ($payments as $p)
                            <option value="{{ $p->id }}">{{ $p->receipt_no }} — ৳{{ number_format($p->amount_poisha / 100, 2) }} ({{ $p->campus?->name_en }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label mb-1">Amount (৳)</label>
                    <input type="number" step="0.01" min="0.01" name="amount" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label mb-1">Reason</label>
                    <input type="text" name="reason" class="form-control" maxlength="500">
                </div>
                <div class="col-auto"><button class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Request</button></div>
            </form>
        </div>
    </div>
@endif
@endsection
