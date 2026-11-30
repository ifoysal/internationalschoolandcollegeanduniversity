@extends('layouts.app')

@section('title', 'Examination sessions — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Examination sessions</h1>
    @if(auth()->user()->hasPermission('exams.manage'))
        <a href="{{ route('admin.exam-sessions.create') }}" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">New session</a>
    @endif
</div>

<div class="card erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Campus</th>
                    <th>Academic year</th>
                    <th>Term</th>
                    <th>Exams</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($sessions as $s)
                    <tr>
                        <td>{{ $s->name }}</td>
                        <td>{{ $s->campus?->name_en }}</td>
                        <td>{{ $s->academicYear?->name }}</td>
                        <td>{{ $s->term?->name }}</td>
                        <td>{{ $s->exams->count() }}</td>
                        <td><span class="badge {{ $s->status === 'open' ? 'bg-success' : ($s->status === 'draft' ? 'bg-warning text-dark' : 'bg-secondary') }}">{{ $s->status }}</span></td>
                        <td class="text-end">
                            <a href="{{ route('admin.exam-sessions.show', $s) }}" class="btn btn-sm btn-outline-secondary">Open</a>
                            @if(auth()->user()->hasPermission('exams.manage'))
                                <a href="{{ route('admin.exam-sessions.edit', $s) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No examination sessions found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($sessions->hasPages())
        <div class="card-body border-top">{{ $sessions->links() }}</div>
    @endif
</div>
@endsection
