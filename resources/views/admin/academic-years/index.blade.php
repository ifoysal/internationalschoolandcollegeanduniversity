@extends('layouts.app')

@section('title', 'Academic years — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Academic years</h1>
    @if(auth()->user()->hasPermission('academic_years.manage'))
        <a href="{{ route('admin.academic-years.create') }}" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">New year</a>
    @endif
</div>

<div class="card erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Starts</th>
                    <th>Ends</th>
                    <th>Terms</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($years as $year)
                    <tr>
                        <td>{{ $year->name }}</td>
                        <td>{{ $year->starts_on->toDateString() }}</td>
                        <td>{{ $year->ends_on->toDateString() }}</td>
                        <td>{{ $year->terms_count }}</td>
                        <td><span class="badge bg-{{ ['open' => 'success', 'planned' => 'info', 'closed' => 'secondary', 'archived' => 'dark'][$year->status] ?? 'secondary' }}">{{ $year->status }}</span></td>
                        <td class="text-end">
                            @if(auth()->user()->hasPermission('academic_years.manage'))
                                <a href="{{ route('admin.academic-years.edit', $year) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No academic years found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($years->hasPages())
        <div class="card-body border-top">{{ $years->links() }}</div>
    @endif
</div>
@endsection
