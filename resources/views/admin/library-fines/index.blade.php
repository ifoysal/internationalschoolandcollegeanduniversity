@extends('layouts.app')

@section('title', 'Library Fines — '.config('app.name'))

@section('content')
@php $canManage = auth()->user()->hasPermission('library.fines.manage'); @endphp
<div class="row">
    <div class="col-lg-8">
        <h1 class="h4 mb-4">Library — Fines</h1>
        <div class="card erp-card">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr><th>Member</th><th>Type</th><th>Amount</th><th>Reason</th><th>Status</th><th>Issued</th><th></th></tr>
                    </thead>
                    <tbody>
                        @forelse ($fines as $fine)
                            <tr>
                                <td>{{ $fine->membership?->displayName() }}<div class="small text-muted">{{ $fine->membership?->membership_no }}</div></td>
                                <td><span class="badge bg-secondary">{{ $fine->fine_type }}</span></td>
                                <td class="fw-semibold">{{ \App\Support\Money::format($fine->amount_poisha) }}</td>
                                <td class="small">{{ $fine->reason ?? '—' }}</td>
                                <td><span class="badge bg-{{ $fine->status === 'pending' ? 'warning' : ($fine->status === 'paid' ? 'success' : 'secondary') }}">{{ $fine->status }}</span></td>
                                <td class="small">{{ $fine->created_at?->format('d M Y') }}</td>
                                <td class="text-end">
                                    @if ($canManage && $fine->status === 'pending')
                                        <form method="POST" action="{{ route('admin.library-fines.update', $fine) }}" class="d-flex gap-1 justify-content-end">
                                            @csrf @method('PUT')
                                            <input type="hidden" name="status" value="paid">
                                            <button class="btn btn-sm btn-outline-success" title="Mark paid">Paid</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.library-fines.update', $fine) }}" class="d-flex gap-1 justify-content-end mt-1">
                                            @csrf @method('PUT')
                                            <input type="hidden" name="status" value="waived">
                                            <button class="btn btn-sm btn-outline-secondary" title="Waive">Waive</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">No fines found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($fines->hasPages())
                <div class="card-body border-top">{{ $fines->links() }}</div>
            @endif
        </div>
    </div>

    @if ($canManage)
    <div class="col-lg-4">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h2 class="h6 mb-3">Record fine</h2>
                <form method="POST" action="{{ route('admin.library-fines.store') }}">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label">Member *</label>
                        <select class="form-select" name="library_membership_id" required>
                            <option value="">— Select member —</option>
                            @foreach ($memberships as $m)
                                <option value="{{ $m->id }}">{{ $m->displayName() }} — {{ $m->membership_no }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Type *</label>
                        <select class="form-select" name="fine_type" required>
                            @foreach (['damage' => 'Damage', 'lost' => 'Lost', 'overdue' => 'Overdue', 'other' => 'Other'] as $v => $l)
                                <option value="{{ $v }}">{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Amount (BDT) *</label>
                        <input type="number" class="form-control" name="amount" step="0.01" min="0.01" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Reason</label>
                        <input type="text" class="form-control" name="reason">
                    </div>
                    <button class="btn btn-primary btn-sm" style="background:var(--erp-teal);border-color:var(--erp-teal)">Record fine</button>
                </form>
            </div>
        </div>
    </div>
    @endif
</div>
@endsection
