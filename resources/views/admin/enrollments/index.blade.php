@extends('layouts.app')

@section('title', 'Enrollments — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Enrollments</h1>
    @if(auth()->user()->hasPermission('enrollments.manage'))
        <a href="{{ route('admin.enrollments.create') }}" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">New enrollment</a>
    @endif
</div>

<div class="card erp-card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-md-4">
                <select class="form-select" name="year">
                    <option value="">All years</option>
                    @foreach ($years as $year)
                        <option value="{{ $year->id }}" @selected(request('year') === $year->id)>{{ $year->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <select class="form-select" name="status">
                    <option value="">All statuses</option>
                    @foreach (['active', 'promoted', 'retained', 'transferred', 'withdrawn', 'graduated'] as $s)
                        <option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <button class="btn btn-outline-primary btn-sm">Filter</button>
            </div>
        </form>
    </div>
</div>

<div class="card erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>Student</th><th>Year</th><th>Program</th><th>Class</th><th>Section</th><th>Roll</th><th>Campus</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
                @forelse ($enrollments as $e)
                    <tr>
                        <td><a href="{{ route('admin.students.show', $e->student_id) }}">{{ $e->student?->profile?->name_en ?? $e->student?->student_no }}</a></td>
                        <td>{{ $e->academicYear?->name }}</td>
                        <td>{{ $e->program?->name_en }}</td>
                        <td>{{ $e->class?->name_en }}</td>
                        <td>{{ $e->section?->name ?? '—' }}</td>
                        <td>{{ $e->roll_no ?? '—' }}</td>
                        <td>{{ $e->campus?->name_en }}</td>
                        <td><span class="badge bg-{{ $e->status === 'active' ? 'success' : 'secondary' }}">{{ $e->status }}</span></td>
                        <td class="text-end">
                            @if(auth()->user()->hasPermission('enrollments.manage'))
                                <a href="{{ route('admin.enrollments.edit', $e) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center text-muted py-4">No enrollments found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($enrollments->hasPages())
        <div class="card-body border-top">{{ $enrollments->links() }}</div>
    @endif
</div>
@endsection
