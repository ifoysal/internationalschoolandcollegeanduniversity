@extends('layouts.app')

@section('title', 'Designations — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Designations</h1>
    @if(auth()->user()->hasPermission('employees.manage'))
        <a href="{{ route('admin.designations.create') }}" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">New designation</a>
    @endif
</div>

<div class="card erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Name</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($designations as $designation)
                    <tr>
                        <td><code>{{ $designation->code }}</code></td>
                        <td>{{ $designation->name_en }}@if($designation->name_bn) <span class="text-muted">· {{ $designation->name_bn }}</span>@endif</td>
                        <td><span class="badge {{ $designation->status === 'active' ? 'bg-success' : 'bg-secondary' }}">{{ $designation->status }}</span></td>
                        <td class="text-end">
                            @if(auth()->user()->hasPermission('employees.manage'))
                                <a href="{{ route('admin.designations.edit', $designation) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-4">No designations found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($designations->hasPages())
        <div class="card-body border-top">{{ $designations->links() }}</div>
    @endif
</div>
@endsection
