@extends('layouts.app')

@section('title', 'Employee — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Employee {{ $employee->employee_no }}</h1>
    <a href="{{ route('admin.employees.index') }}" class="btn btn-outline-secondary">Back</a>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card erp-card">
            <div class="card-body">
                <h2 class="h6 text-muted mb-3">Details</h2>
                <dl class="row mb-0">
                    <dt class="col-5">Name</dt><dd class="col-7">{{ $employee->user?->profile?->full_name_en ?? '—' }}</dd>
                    <dt class="col-5">Campus</dt><dd class="col-7">{{ $employee->campus?->name_en }}</dd>
                    <dt class="col-5">Department</dt><dd class="col-7">{{ $employee->department?->name_en ?? '—' }}</dd>
                    <dt class="col-5">Designation</dt><dd class="col-7">{{ $employee->designation?->name_en ?? '—' }}</dd>
                    <dt class="col-5">Joined</dt><dd class="col-7">{{ $employee->joined_on?->toDateString() ?? '—' }}</dd>
                    <dt class="col-5">Status</dt><dd class="col-7"><span class="badge {{ $employee->status === 'active' ? 'bg-success' : 'bg-secondary' }}">{{ $employee->status }}</span></dd>
                </dl>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card erp-card">
            <div class="card-body">
                <h2 class="h6 text-muted mb-3">Teaching assignments</h2>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Year</th><th>Class</th><th>Section</th><th>Subject</th><th>Role</th><th>Status</th></tr></thead>
                        <tbody>
                            @forelse ($employee->assignments as $a)
                                <tr>
                                    <td>{{ $a->academicYear?->name }}</td>
                                    <td>{{ $a->class?->name_en }}</td>
                                    <td>{{ $a->section?->name ?? '—' }}</td>
                                    <td>{{ $a->subject?->name_en }}</td>
                                    <td>{{ str_replace('_', ' ', $a->role) }}</td>
                                    <td><span class="badge {{ $a->status === 'active' ? 'bg-success' : 'bg-secondary' }}">{{ $a->status }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-3">No assignments.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
