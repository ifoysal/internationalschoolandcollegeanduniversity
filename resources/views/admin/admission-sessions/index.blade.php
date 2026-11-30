@extends('layouts.app')

@section('title', 'Admission sessions — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Admission sessions</h1>
    @if(auth()->user()->hasPermission('admissions.manage'))
        <a href="{{ route('admin.admission-sessions.create') }}" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">New session</a>
    @endif
</div>

@if (session('status'))
    <div class="alert alert-success py-2">{{ session('status') }}</div>
@endif

<div class="card erp-card">
    <div class="card-body p-0">
        <table class="table table-hover mb-0 align-middle">
            <thead><tr>
                <th>Name</th><th>Academic year</th><th>Campus</th><th>Opens</th><th>Closes</th><th>Status</th><th>Circulars</th><th>Applications</th><th></th>
            </tr></thead>
            <tbody>
            @forelse ($sessions as $s)
                <tr>
                    <td><a href="{{ route('admin.admission-sessions.show', $s) }}">{{ $s->name }}</a></td>
                    <td>{{ $s->academicYear?->name }}</td>
                    <td>{{ $s->campus?->name_en }}</td>
                    <td>{{ $s->opens_on?->format('d M Y') ?? '—' }}</td>
                    <td>{{ $s->closes_on?->format('d M Y') ?? '—' }}</td>
                    <td><span class="badge text-bg-{{ $s->status === 'open' ? 'success' : ($s->status === 'closed' ? 'secondary' : 'warning') }}">{{ ucfirst($s->status) }}</span></td>
                    <td>{{ $s->circulars->count() }}</td>
                    <td>{{ $s->applications->count() }}</td>
                    <td class="text-end">
                        @if(auth()->user()->hasPermission('admissions.manage'))
                            <a href="{{ route('admin.admission-sessions.edit', $s) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="9" class="text-center text-muted py-4">No admission sessions yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $sessions->links() }}</div>
@endsection
