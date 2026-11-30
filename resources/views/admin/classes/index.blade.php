@extends('layouts.app')

@section('title', 'Classes — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Classes</h1>
    @if(auth()->user()->hasPermission('classes.manage'))
        <a href="{{ route('admin.classes.create') }}" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">New class</a>
    @endif
</div>

<div class="card erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Class</th>
                    <th>Program</th>
                    <th>Campus</th>
                    <th>Level</th>
                    <th>Seq</th>
                    <th>Sections</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($classes as $class)
                    <tr>
                        <td>{{ $class->name_en }}</td>
                        <td>{{ $class->program?->name_en ?? '—' }}</td>
                        <td>{{ $class->campus?->name_en }}</td>
                        <td>{{ $class->educationLevel?->name_en ?? '—' }}</td>
                        <td>{{ $class->sequence }}</td>
                        <td>{{ $class->sections->count() }}</td>
                        <td class="text-end">
                            @if(auth()->user()->hasPermission('classes.manage'))
                                <a href="{{ route('admin.classes.edit', $class) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No classes found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($classes->hasPages())
        <div class="card-body border-top">{{ $classes->links() }}</div>
    @endif
</div>
@endsection
