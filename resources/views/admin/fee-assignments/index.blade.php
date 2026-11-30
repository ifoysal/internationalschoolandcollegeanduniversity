@extends('layouts.app')

@section('title', 'Fee assignments — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Student fee assignments</h1>
</div>

@if (session('status'))
    <div class="alert alert-success py-2">{{ session('status') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
@endif

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card erp-card mb-3">
            <div class="card-header"><h2 class="h6 mb-0">Assign fee structure</h2></div>
            <div class="card-body">
                @if(auth()->user()->hasPermission('fees.manage'))
                    <form method="POST" action="{{ route('admin.fee-assignments.store') }}" class="row g-2 align-items-end">
                        @csrf
                        <div class="col-md-5">
                            <label class="form-label mb-1">Enrollment</label>
                            <select name="enrollment_id" class="form-select" required>
                                <option value="">Select student…</option>
                                @foreach ($enrollments as $e)
                                    <option value="{{ $e->id }}">{{ $e->student?->profile?->name_en ?? '—' }} — {{ $e->campus?->name_en }} ({{ $e->student?->student_no }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label mb-1">Fee structure</label>
                            <select name="structure_id" class="form-select" required>
                                <option value="">Select…</option>
                                @foreach ($structures as $s)
                                    <option value="{{ $s->id }}">{{ $s->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label mb-1">Effective from</label>
                            <input type="date" name="effective_from" class="form-control" value="{{ now()->toDateString() }}" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label mb-1">Effective to</label>
                            <input type="date" name="effective_to" class="form-control">
                        </div>
                        <div class="col-auto"><button class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Assign</button></div>
                    </form>
                @endif
            </div>
        </div>

        <div class="card erp-card">
            <div class="card-body border-bottom">
                <form method="GET" class="row g-2 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label mb-1">Structure</label>
                        <select class="form-select" name="structure_id">
                            <option value="">All</option>
                            @foreach ($structures as $s)
                                <option value="{{ $s->id }}" @selected(request('structure_id') === $s->id)>{{ $s->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-auto"><button class="btn btn-outline-secondary">Filter</button></div>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr><th>Student</th><th>Campus</th><th>Structure</th><th>From</th><th>To</th><th></th></tr>
                    </thead>
                    <tbody>
                        @forelse ($assignments as $a)
                            <tr>
                                <td>{{ $a->enrollment?->student?->profile?->name_en ?? '—' }}</td>
                                <td>{{ $a->enrollment?->campus?->name_en }}</td>
                                <td>{{ $a->structure?->name }}</td>
                                <td>{{ $a->effective_from->toDateString() }}</td>
                                <td>{{ $a->effective_to?->toDateString() ?? '—' }}</td>
                                <td class="text-end">
                                    @if(auth()->user()->hasPermission('fees.manage'))
                                        <form method="POST" action="{{ route('admin.fee-assignments.destroy', $a) }}" class="d-inline" onsubmit="return confirm('Remove assignment?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger">Remove</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">No fee assignments.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($assignments->hasPages())
                <div class="card-body border-top">{{ $assignments->links() }}</div>
            @endif
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card erp-card mb-3">
            <div class="card-header"><h2 class="h6 mb-0">Fee adjustments</h2></div>
            <div class="card-body">
                @if(auth()->user()->hasPermission('fees.manage'))
                    <form method="POST" action="{{ route('admin.fee-adjustments.store') }}" class="row g-2 align-items-end">
                        @csrf
                        <div class="col-md-6">
                            <label class="form-label mb-1">Enrollment</label>
                            <select name="enrollment_id" class="form-select" required>
                                <option value="">Select…</option>
                                @foreach ($enrollments as $e)
                                    <option value="{{ $e->id }}">{{ $e->student?->profile?->name_en ?? '—' }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label mb-1">Type</label>
                            <select name="type" class="form-select" required>
                                <option value="discount">Discount</option>
                                <option value="waiver">Waiver</option>
                                <option value="surcharge">Surcharge</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label mb-1">Amount (৳)</label>
                            <input type="number" step="0.01" min="0.01" name="amount" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label mb-1">Fee type (optional)</label>
                            <select name="fee_type_id" class="form-select">
                                <option value="">Any</option>
                                @foreach ($feeTypes as $t)
                                    <option value="{{ $t->id }}">{{ $t->code }} — {{ $t->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <input type="text" name="reason" class="form-control" placeholder="Reason">
                        </div>
                        <div class="col-auto"><button class="btn btn-sm btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Record</button></div>
                    </form>
                @endif
            </div>
        </div>

        <div class="card erp-card">
            <div class="card-header"><h2 class="h6 mb-0">Recent adjustments</h2></div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Student</th><th>Type</th><th>Amount</th><th>By</th></tr></thead>
                    <tbody>
                        @forelse ($adjustments as $adj)
                            <tr>
                                <td>{{ $adj->enrollment?->student?->profile?->name_en ?? '—' }}</td>
                                <td><span class="badge bg-secondary">{{ ucfirst($adj->type) }}</span></td>
                                <td>৳{{ number_format($adj->amount_poisha / 100, 2) }}</td>
                                <td>{{ $adj->approver?->email ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-3">No adjustments.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
