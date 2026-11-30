@extends('layouts.app')

@section('title', 'Departments — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Departments</h1>
    @if(auth()->user()->hasPermission('departments.manage'))
        <a href="{{ route('admin.departments.create') }}" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">New department</a>
    @endif
</div>

<div class="card erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Name</th>
                    <th>Campus</th>
                    <th>Faculty</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($departments as $department)
                    <tr>
                        <td><code>{{ $department->code }}</code></td>
                        <td>{{ $department->name_en }}</td>
                        <td>{{ $department->campus?->name_en }}</td>
                        <td>{{ $department->faculty?->name_en ?? '—' }}</td>
                        <td class="text-end">
                            @if(auth()->user()->hasPermission('departments.manage'))
                                <a href="{{ route('admin.departments.edit', $department) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">No departments found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($departments->hasPages())
        <div class="card-body border-top">{{ $departments->links() }}</div>
    @endif
</div>
@endsection
