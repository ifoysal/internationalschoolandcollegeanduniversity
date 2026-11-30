@extends('layouts.app')

@section('title', 'Programs — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Programs</h1>
    @if(auth()->user()->hasPermission('programs.manage'))
        <a href="{{ route('admin.programs.create') }}" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">New program</a>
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
                    <th>Department</th>
                    <th>Level</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($programs as $program)
                    <tr>
                        <td><code>{{ $program->code }}</code></td>
                        <td>{{ $program->name_en }}</td>
                        <td>{{ $program->campus?->name_en }}</td>
                        <td>{{ $program->department?->name_en ?? '—' }}</td>
                        <td>{{ $program->educationLevel?->name_en ?? '—' }}</td>
                        <td><span class="badge bg-{{ $program->status === 'active' ? 'success' : 'secondary' }}">{{ $program->status }}</span></td>
                        <td class="text-end">
                            @if(auth()->user()->hasPermission('programs.manage'))
                                <a href="{{ route('admin.programs.edit', $program) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No programs found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($programs->hasPages())
        <div class="card-body border-top">{{ $programs->links() }}</div>
    @endif
</div>
@endsection
