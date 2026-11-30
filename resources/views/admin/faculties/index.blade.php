@extends('layouts.app')

@section('title', 'Faculties — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Faculties</h1>
    @if(auth()->user()->hasPermission('faculties.manage'))
        <a href="{{ route('admin.faculties.create') }}" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">New faculty</a>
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
                    <th>Departments</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($faculties as $faculty)
                    <tr>
                        <td><code>{{ $faculty->code }}</code></td>
                        <td>{{ $faculty->name_en }}</td>
                        <td>{{ $faculty->campus?->name_en }}</td>
                        <td>{{ $faculty->departments->count() }}</td>
                        <td class="text-end">
                            @if(auth()->user()->hasPermission('faculties.manage'))
                                <a href="{{ route('admin.faculties.edit', $faculty) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">No faculties found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($faculties->hasPages())
        <div class="card-body border-top">{{ $faculties->links() }}</div>
    @endif
</div>
@endsection
