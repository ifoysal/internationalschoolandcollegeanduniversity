@extends('layouts.app')

@section('title', 'Employee attendance — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Employee attendance</h1>
    <a href="{{ route('admin.attendance.index') }}" class="btn btn-outline-secondary">Student attendance</a>
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card erp-card">
            <div class="card-header"><h2 class="h6 mb-0">Record attendance</h2></div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.employee-attendance.upsert') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Employee</label>
                        <select name="employee_id" class="form-select" required>
                            <option value="">Select…</option>
                            @foreach ($employees as $e)
                                <option value="{{ $e->id }}" @selected(old('employee_id') === $e->id)>{{ $e->user?->profile?->full_name_en ?? $e->employee_no }} ({{ $e->employee_no }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Date</label>
                        <input type="date" name="date" class="form-control" value="{{ old('date', now()->toDateString()) }}" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label">In at</label>
                            <input type="time" name="in_at" class="form-control" value="{{ old('in_at') }}">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Out at</label>
                            <input type="time" name="out_at" class="form-control" value="{{ old('out_at') }}">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select" required>
                            @foreach (['present', 'absent', 'leave', 'holiday', 'half_day'] as $s)
                                <option value="{{ $s }}" @selected(old('status', 'present') === $s)>{{ str_replace('_', ' ', ucfirst($s)) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button class="btn btn-primary w-100" style="background:var(--erp-teal);border-color:var(--erp-teal)">Save</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card erp-card">
            <div class="card-body border-bottom">
                <form method="GET" class="row g-2 align-items-end">
                    <div class="col-md-5">
                        <label class="form-label mb-1">Employee</label>
                        <select class="form-select" name="employee_id">
                            <option value="">All</option>
                            @foreach ($employees as $e)
                                <option value="{{ $e->id }}" @selected(request('employee_id') === $e->id)>{{ $e->user?->profile?->full_name_en ?? $e->employee_no }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label mb-1">Date</label>
                        <input type="date" class="form-control" name="date" value="{{ request('date') }}">
                    </div>
                    <div class="col-auto"><button class="btn btn-outline-secondary">Filter</button></div>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr><th>Date</th><th>Employee</th><th>Campus</th><th>In</th><th>Out</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($records as $r)
                            <tr>
                                <td>{{ $r->date->toDateString() }}</td>
                                <td>{{ $r->employee?->user?->profile?->full_name_en ?? $r->employee?->employee_no ?? '—' }}</td>
                                <td>{{ $r->employee?->campus?->name_en ?? '—' }}</td>
                                <td>{{ $r->in_at ?? '—' }}</td>
                                <td>{{ $r->out_at ?? '—' }}</td>
                                <td><span class="badge bg-secondary">{{ str_replace('_', ' ', ucfirst($r->status)) }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">No employee attendance records.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($records->hasPages())
                <div class="card-body border-top">{{ $records->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
