@extends('layouts.app')

@section('title', 'Assignments — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Assignments</h1>
    @if(auth()->user()->hasPermission('teaching.manage'))
        <a href="{{ route('admin.assignments.create') }}" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">New assignment</a>
    @endif
</div>

<div class="card erp-card">
    <div class="card-body border-bottom">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label mb-1">Status</label>
                <select class="form-select" name="status">
                    <option value="">All</option>
                    @foreach (['draft', 'published', 'closed'] as $s)
                        <option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto"><button class="btn btn-outline-secondary">Filter</button></div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>Title</th><th>Section</th><th>Subject</th><th>Max marks</th><th>Due</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
                @forelse ($assignments as $a)
                    <tr>
                        <td class="fw-semibold">{{ $a->title }}</td>
                        <td>{{ $a->section?->class?->name_en }} / {{ $a->section?->name }}</td>
                        <td>{{ $a->subject?->name_en }}</td>
                        <td>{{ $a->max_marks ?? '—' }}</td>
                        <td>{{ $a->due_on?->toDateString() ?? '—' }}</td>
                        <td><span class="badge {{ ['draft' => 'bg-secondary', 'published' => 'bg-success', 'closed' => 'bg-dark'][$a->status] ?? 'bg-secondary' }}">{{ ucfirst($a->status) }}</span></td>
                        <td class="text-end">
                            <a href="{{ route('admin.assignments.show', $a) }}" class="btn btn-sm btn-outline-primary">Submissions</a>
                            @if(auth()->user()->hasPermission('teaching.manage'))
                                <a href="{{ route('admin.assignments.edit', $a) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                                <form method="POST" action="{{ route('admin.assignments.destroy', $a) }}" class="d-inline" onsubmit="return confirm('Remove this assignment?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No assignments found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($assignments->hasPages())
        <div class="card-body border-top">{{ $assignments->links() }}</div>
    @endif
</div>
@endsection
