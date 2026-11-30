@extends('layouts.app')

@section('title', 'Employees — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Employees</h1>
    @if(auth()->user()->hasPermission('employees.manage'))
        <a href="{{ route('admin.employees.create') }}" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">New employee</a>
    @endif
</div>

<div class="card erp-card">
    <div class="card-body border-bottom">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <input type="text" class="form-control" name="q" value="{{ request('q') }}" placeholder="Search employee no…">
            </div>
            <div class="col-auto"><button class="btn btn-outline-secondary">Search</button></div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Emp #</th>
                    <th>Name</th>
                    <th>Campus</th>
                    <th>Department</th>
                    <th>Designation</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($employees as $employee)
                    <tr>
                        <td><code>{{ $employee->employee_no }}</code></td>
                        <td>{{ $employee->user?->profile?->full_name_en ?? '—' }}</td>
                        <td>{{ $employee->campus?->name_en }}</td>
                        <td>{{ $employee->department?->name_en ?? '—' }}</td>
                        <td>{{ $employee->designation?->name_en ?? '—' }}</td>
                        <td><span class="badge {{ $employee->status === 'active' ? 'bg-success' : 'bg-secondary' }}">{{ $employee->status }}</span></td>
                        <td class="text-end">
                            <a href="{{ route('admin.employees.show', $employee) }}" class="btn btn-sm btn-outline-secondary">View</a>
                            @if(auth()->user()->hasPermission('employees.manage'))
                                <a href="{{ route('admin.employees.edit', $employee) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No employees found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($employees->hasPages())
        <div class="card-body border-top">{{ $employees->links() }}</div>
    @endif
</div>
@endsection
