@extends('layouts.app')

@section('title', 'Leave applications — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Leave applications</h1>
    @if(auth()->user()->hasPermission('leave.apply'))
        <a href="{{ route('admin.leave-applications.create') }}" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">New application</a>
    @endif
</div>

<div class="card erp-card">
    <div class="card-body border-bottom">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label mb-1">Status</label>
                <select class="form-select" name="status">
                    <option value="">All</option>
                    @foreach (['pending', 'approved', 'rejected', 'cancelled'] as $s)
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
                <tr><th>Applicant</th><th>Employee</th><th>Type</th><th>From</th><th>To</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
                @forelse ($applications as $a)
                    <tr>
                        <td>{{ $a->applicant?->profile?->full_name_en ?? $a->applicant?->email ?? '—' }}</td>
                        <td>{{ $a->employee?->user?->profile?->full_name_en ?? $a->employee?->employee_no ?? '—' }}</td>
                        <td>{{ $a->leaveType?->name_en }}</td>
                        <td>{{ $a->from_date->toDateString() }}</td>
                        <td>{{ $a->to_date->toDateString() }}</td>
                        <td><span class="badge {{ ['pending' => 'bg-warning text-dark', 'approved' => 'bg-success', 'rejected' => 'bg-danger', 'cancelled' => 'bg-secondary'][$a->status] ?? 'bg-secondary' }}">{{ ucfirst($a->status) }}</span></td>
                        <td class="text-end"><a href="{{ route('admin.leave-applications.show', $a) }}" class="btn btn-sm btn-outline-secondary">Open</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No leave applications found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($applications->hasPages())
        <div class="card-body border-top">{{ $applications->links() }}</div>
    @endif
</div>
@endsection
