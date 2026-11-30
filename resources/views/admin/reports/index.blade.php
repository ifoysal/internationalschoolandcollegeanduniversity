@extends('layouts.app')

@section('title', 'Reports — '.config('app.name'))

@section('content')
@php
    $canSchedule = auth()->user()->hasPermission('reports.schedule');
    $grouped = collect($reports)->groupBy(fn ($r, $k) => explode('.', $k)[0]);
    $domainNames = ['academic' => 'Academic', 'finance' => 'Finance', 'hr' => 'HR', 'ops' => 'Operations'];
@endphp
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Reports &amp; analytics</h1>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.reports.trial-balance') }}" class="btn btn-outline-secondary btn-sm">Trial balance</a>
        <a href="{{ route('admin.reports.ledger') }}" class="btn btn-outline-secondary btn-sm">Ledger</a>
        <a href="{{ route('admin.reports.cashbook') }}" class="btn btn-outline-secondary btn-sm">Cashbook</a>
    </div>
</div>

@if (session('status'))
    <div class="alert alert-success py-2">{{ session('status') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
@endif

@foreach ($domainNames as $domain => $label)
    @if(isset($grouped[$domain]))
        <h2 class="h6 text-muted text-uppercase mt-4 mb-2">{{ $label }}</h2>
        <div class="row g-3 mb-2">
            @foreach ($grouped[$domain] as $key => $r)
                <div class="col-md-4">
                    <a href="{{ route('admin.reports.show', $key) }}" class="card erp-card text-decoration-none h-100">
                        <div class="card-body">
                            <h3 class="h6 mb-1">{{ $r[1] }}</h3>
                            <p class="text-muted small mb-0">{{ $r[2] }}</p>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
    @endif
@endforeach

<div class="row g-3 mt-2">
    <div class="col-lg-7">
        <div class="card erp-card">
            <div class="card-header"><h2 class="h6 mb-0">Scheduled reports</h2></div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Name</th><th>Report</th><th>Frequency</th><th>Next run</th><th>By</th><th></th></tr></thead>
                    <tbody>
                        @forelse ($schedules as $s)
                            <tr>
                                <td class="fw-semibold">{{ $s->name }}</td>
                                <td><code class="small">{{ $s->report_key }}</code></td>
                                <td>{{ ucfirst($s->frequency) }}</td>
                                <td>{{ $s->next_run_at?->format('d M Y') ?? '—' }}</td>
                                <td>{{ $s->creator?->name_en ?? '—' }}</td>
                                <td class="text-end">
                                    @if($canSchedule)
                                        <form method="POST" action="{{ route('admin.reports.schedules.destroy', $s) }}" class="d-inline" onsubmit="return confirm('Remove schedule?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger">×</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-3">No scheduled reports.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @if($canSchedule)
    <div class="col-lg-5">
        <div class="card erp-card">
            <div class="card-header"><h2 class="h6 mb-0">Schedule a report</h2></div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.reports.schedules.store') }}">
                    @csrf
                    <div class="mb-2"><input type="text" name="name" class="form-control" placeholder="Name *" required maxlength="120"></div>
                    <div class="mb-2">
                        <select name="report_key" class="form-select" required>
                            <option value="">Report *</option>
                            @foreach ($reportKeys as $k)
                                <option value="{{ $k }}">{{ $reports[$k][1] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <select name="frequency" class="form-select" required>
                                <option value="daily">Daily</option>
                                <option value="weekly" selected>Weekly</option>
                                <option value="monthly">Monthly</option>
                            </select>
                        </div>
                        <div class="col-6"><input type="text" name="recipients" class="form-control" placeholder="Recipients (emails, comma-sep)"></div>
                    </div>
                    <button class="btn btn-sm btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Schedule</button>
                </form>
                <p class="text-muted small mt-2 mb-0">Delivery runs via the scheduler; exports are logged in export batches.</p>
            </div>
        </div>
    </div>
    @endif
</div>
@endsection
