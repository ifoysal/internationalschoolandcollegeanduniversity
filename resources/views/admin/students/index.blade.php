@extends('layouts.app')

@section('title', 'Students — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Students</h1>
    @if(auth()->user()->hasPermission('students.manage'))
        <a href="{{ route('admin.students.create') }}" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">New student</a>
    @endif
</div>

<div class="card erp-card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-md-5">
                <input type="text" class="form-control" name="q" value="{{ request('q') }}" placeholder="Search student no or name">
            </div>
            <div class="col-md-4">
                <select class="form-select" name="status">
                    <option value="">All statuses</option>
                    @foreach (['applicant', 'active', 'suspended', 'withdrawn', 'graduated', 'transferred'] as $s)
                        <option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <button class="btn btn-outline-primary btn-sm">Filter</button>
            </div>
        </form>
    </div>
</div>

<div class="card erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>Student no</th><th>Name</th><th>Father</th><th>Status</th><th>Admitted</th><th></th></tr>
            </thead>
            <tbody>
                @forelse ($students as $student)
                    <tr>
                        <td><code>{{ $student->student_no }}</code></td>
                        <td>{{ $student->profile?->name_en ?? '—' }}</td>
                        <td>{{ $student->profile?->father_name ?? '—' }}</td>
                        <td><span class="badge bg-{{ ['active' => 'success', 'applicant' => 'info', 'suspended' => 'warning', 'withdrawn' => 'secondary', 'graduated' => 'primary', 'transferred' => 'dark'][$student->status] ?? 'secondary' }}">{{ $student->status }}</span></td>
                        <td>{{ $student->admitted_on?->toDateString() ?? '—' }}</td>
                        <td class="text-end">
                            <a href="{{ route('admin.students.show', $student) }}" class="btn btn-sm btn-outline-primary">View</a>
                            @if(auth()->user()->hasPermission('students.manage'))
                                <a href="{{ route('admin.students.edit', $student) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No students found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($students->hasPages())
        <div class="card-body border-top">{{ $students->links() }}</div>
    @endif
</div>
@endsection
