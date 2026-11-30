@extends('layouts.app')

@section('title', 'Leave types — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Leave types</h1>
    @if(auth()->user()->hasPermission('leave.manage'))
        <a href="{{ route('admin.leave-types.create') }}" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">New type</a>
    @endif
</div>

<div class="card erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>Code</th><th>Name</th><th>Campus</th><th>Paid</th><th>Max days</th><th></th></tr>
            </thead>
            <tbody>
                @forelse ($types as $t)
                    <tr>
                        <td><code>{{ $t->code }}</code></td>
                        <td>{{ $t->name_en }}@if($t->name_bn) <span class="text-muted">· {{ $t->name_bn }}</span>@endif</td>
                        <td>{{ $t->campus?->name_en ?? 'All campuses' }}</td>
                        <td>{!! $t->is_paid ? '<span class="badge bg-success">Paid</span>' : '<span class="badge bg-secondary">Unpaid</span>' !!}</td>
                        <td>{{ $t->max_days ?? '—' }}</td>
                        <td class="text-end">
                            @if(auth()->user()->hasPermission('leave.manage'))
                                <a href="{{ route('admin.leave-types.edit', $t) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No leave types found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($types->hasPages())
        <div class="card-body border-top">{{ $types->links() }}</div>
    @endif
</div>
@endsection
