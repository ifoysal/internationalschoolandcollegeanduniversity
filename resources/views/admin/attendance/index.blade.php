@extends('layouts.app')

@section('title', 'Attendance — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Attendance sessions</h1>
    @if(auth()->user()->hasPermission('attendance.manage'))
        <a href="{{ route('admin.attendance.create') }}" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">New session</a>
    @endif
</div>

<div class="card erp-card">
    <div class="card-body border-bottom">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label mb-1">Section</label>
                <select class="form-select" name="section_id">
                    <option value="">All sections</option>
                    @foreach ($sections as $s)
                        <option value="{{ $s->id }}" @selected(request('section_id') === $s->id)>{{ $s->class?->name_en }} — {{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label mb-1">Status</label>
                <select class="form-select" name="status">
                    <option value="">All</option>
                    <option value="open" @selected(request('status') === 'open')>Open</option>
                    <option value="closed" @selected(request('status') === 'closed')>Closed</option>
                </select>
            </div>
            <div class="col-auto"><button class="btn btn-outline-secondary">Filter</button></div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Campus</th>
                    <th>Class</th>
                    <th>Section</th>
                    <th>Subject</th>
                    <th>Teacher</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($sessions as $s)
                    <tr>
                        <td>{{ $s->session_date->toDateString() }}</td>
                        <td>{{ $s->campus?->name_en }}</td>
                        <td>{{ $s->section?->class?->name_en }}</td>
                        <td>{{ $s->section?->name }}</td>
                        <td>{{ $s->subject?->name_en ?? '—' }}</td>
                        <td>{{ $s->employee?->user?->profile?->full_name_en ?? $s->employee?->employee_no ?? '—' }}</td>
                        <td><span class="badge {{ $s->status === 'open' ? 'bg-success' : 'bg-secondary' }}">{{ $s->status }}</span></td>
                        <td class="text-end">
                            @if(auth()->user()->hasPermission('attendance.manage') && $s->status === 'open')
                                <a href="{{ route('admin.attendance.show', $s) }}" class="btn btn-sm btn-outline-secondary">Mark</a>
                            @else
                                <a href="{{ route('admin.attendance.show', $s) }}" class="btn btn-sm btn-outline-secondary">View</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">No attendance sessions found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($sessions->hasPages())
        <div class="card-body border-top">{{ $sessions->links() }}</div>
    @endif
</div>
@endsection
