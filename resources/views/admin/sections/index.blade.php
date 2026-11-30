@extends('layouts.app')

@section('title', 'Sections — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Sections</h1>
    @if(auth()->user()->hasPermission('classes.manage'))
        <a href="{{ route('admin.sections.create') }}" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">New section</a>
    @endif
</div>

<div class="card erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Section</th>
                    <th>Class</th>
                    <th>Program</th>
                    <th>Academic year</th>
                    <th>Shift</th>
                    <th>Room</th>
                    <th>Capacity</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($sections as $section)
                    <tr>
                        <td><strong>{{ $section->name }}</strong></td>
                        <td>{{ $section->class?->name_en }}</td>
                        <td>{{ $section->class?->program?->name_en ?? '—' }}</td>
                        <td>{{ $section->academicYear?->name }}</td>
                        <td>{{ $section->shift?->name ?? '—' }}</td>
                        <td>{{ $section->room ? $section->room->building?->name.' '.$section->room->room_no : '—' }}</td>
                        <td>{{ $section->capacity ?? '—' }}</td>
                        <td><span class="badge bg-{{ $section->status === 'active' ? 'success' : 'secondary' }}">{{ $section->status }}</span></td>
                        <td class="text-end">
                            @if(auth()->user()->hasPermission('classes.manage'))
                                <a href="{{ route('admin.sections.edit', $section) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center text-muted py-4">No sections found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($sections->hasPages())
        <div class="card-body border-top">{{ $sections->links() }}</div>
    @endif
</div>
@endsection
