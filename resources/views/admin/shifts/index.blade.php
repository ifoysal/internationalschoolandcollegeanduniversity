@extends('layouts.app')

@section('title', 'Shifts — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Shifts</h1>
    @if(auth()->user()->hasPermission('classes.manage'))
        <a href="{{ route('admin.shifts.create') }}" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">New shift</a>
    @endif
</div>

<div class="card erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Campus</th>
                    <th>Starts</th>
                    <th>Ends</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($shifts as $shift)
                    <tr>
                        <td>{{ $shift->name }}</td>
                        <td>{{ $shift->campus?->name_en }}</td>
                        <td>{{ $shift->starts_at ? substr($shift->starts_at, 0, 5) : '—' }}</td>
                        <td>{{ $shift->ends_at ? substr($shift->ends_at, 0, 5) : '—' }}</td>
                        <td class="text-end">
                            @if(auth()->user()->hasPermission('classes.manage'))
                                <a href="{{ route('admin.shifts.edit', $shift) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">No shifts found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($shifts->hasPages())
        <div class="card-body border-top">{{ $shifts->links() }}</div>
    @endif
</div>
@endsection
