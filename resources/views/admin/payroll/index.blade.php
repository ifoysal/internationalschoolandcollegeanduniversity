@extends('layouts.app')

@section('title', 'Payroll — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Payroll</h1>
</div>

@if (session('status'))
    <div class="alert alert-success py-2">{{ session('status') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
@endif

<div class="row g-3">
    <div class="col-lg-4">
        @if(auth()->user()->hasPermission('payroll.manage'))
            <div class="card erp-card mb-3">
                <div class="card-header"><h2 class="h6 mb-0">New payroll period</h2></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.payroll.periods.store') }}">
                        @csrf
                        <div class="mb-2"><input type="text" name="name" class="form-control" placeholder="Name (e.g. 2026-01) *" required maxlength="40"></div>
                        <div class="mb-2">
                            <select name="kind" class="form-select">
                                <option value="monthly">Monthly</option>
                                <option value="weekly">Weekly</option>
                                <option value="daily">Daily</option>
                            </select>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6"><input type="date" name="starts_on" class="form-control" required></div>
                            <div class="col-6"><input type="date" name="ends_on" class="form-control" required></div>
                        </div>
                        <button class="btn btn-sm btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Create period</button>
                    </form>
                </div>
            </div>
        @endif
    </div>

    <div class="col-lg-8">
        @foreach ($periods as $period)
            <div class="card erp-card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <h2 class="h6 mb-0">{{ $period->name }}</h2>
                        <div class="text-muted small">{{ $period->starts_on->toDateString() }} → {{ $period->ends_on->toDateString() }} · {{ ucfirst($period->kind) }}</div>
                    </div>
                    @if(auth()->user()->hasPermission('payroll.manage') && $period->status === 'open')
                        <form method="POST" action="{{ route('admin.payroll.generate', $period) }}" class="d-flex gap-1">
                            @csrf
                            <select name="campus_id" class="form-select form-select-sm" style="width:auto" required>
                                <option value="">Campus…</option>
                                @foreach ($campuses as $c)
                                    <option value="{{ $c->id }}">{{ $c->name_en }}</option>
                                @endforeach
                            </select>
                            <button class="btn btn-sm btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Generate run</button>
                        </form>
                    @endif
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Campus</th><th>Items</th><th>Gross</th><th>Net</th><th>Status</th><th></th></tr></thead>
                        <tbody>
                            @forelse ($period->runs as $run)
                                <tr>
                                    <td>{{ $run->campus?->name_en }}</td>
                                    <td>{{ $run->items_count ?? $run->items()->count() }}</td>
                                    <td>৳{{ number_format($run->items->sum('gross_poisha') / 100, 2) }}</td>
                                    <td>৳{{ number_format($run->items->sum('net_poisha') / 100, 2) }}</td>
                                    <td><span class="badge {{ ['draft' => 'bg-secondary', 'approved' => 'bg-primary', 'paid' => 'bg-success', 'posted' => 'bg-dark'][$run->status] ?? 'bg-secondary' }}">{{ ucfirst($run->status) }}</span></td>
                                    <td class="text-end"><a href="{{ route('admin.payroll.show', $run) }}" class="btn btn-sm btn-outline-primary">Open</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-3">No runs yet.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endforeach

        @if ($periods->isEmpty())
            <div class="alert alert-info">No payroll periods yet. Create one to start a payroll run.</div>
        @endif
    </div>
</div>
@endsection
