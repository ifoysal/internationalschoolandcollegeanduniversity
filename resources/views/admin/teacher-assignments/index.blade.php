@extends('layouts.app')

@section('title', 'Teacher assignments — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Teacher assignments</h1>
    @if(auth()->user()->hasPermission('teaching.manage'))
        <a href="{{ route('admin.teacher-assignments.create') }}" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">New assignment</a>
    @endif
</div>

<div class="card erp-card">
    <div class="card-body border-bottom">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label mb-1">Academic year</label>
                <select class="form-select" name="academic_year_id">
                    <option value="">All years</option>
                    @foreach ($academicYears as $y)
                        <option value="{{ $y->id }}" @selected(request('academic_year_id') === $y->id)>{{ $y->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto"><button class="btn btn-outline-secondary">Filter</button></div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Teacher</th>
                    <th>Campus</th>
                    <th>Year</th>
                    <th>Class</th>
                    <th>Section</th>
                    <th>Subject</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($assignments as $a)
                    <tr>
                        <td>{{ $a->employee?->user?->profile?->full_name_en ?? $a->employee?->employee_no ?? '—' }}</td>
                        <td>{{ $a->campus?->name_en }}</td>
                        <td>{{ $a->academicYear?->name }}</td>
                        <td>{{ $a->class?->name_en }}</td>
                        <td>{{ $a->section?->name ?? '—' }}</td>
                        <td>{{ $a->subject?->name_en }}</td>
                        <td>{{ str_replace('_', ' ', $a->role) }}</td>
                        <td><span class="badge {{ $a->status === 'active' ? 'bg-success' : 'bg-secondary' }}">{{ $a->status }}</span></td>
                        <td class="text-end">
                            @if(auth()->user()->hasPermission('teaching.manage'))
                                <a href="{{ route('admin.teacher-assignments.show', $a) }}" class="btn btn-sm btn-outline-primary">Open</a>
                                <a href="{{ route('admin.teacher-assignments.edit', $a) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                                <form method="POST" action="{{ route('admin.teacher-assignments.destroy', $a) }}" class="d-inline" onsubmit="return confirm('Remove this assignment?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">Remove</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center text-muted py-4">No teacher assignments found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($assignments->hasPages())
        <div class="card-body border-top">{{ $assignments->links() }}</div>
    @endif
</div>
@endsection
