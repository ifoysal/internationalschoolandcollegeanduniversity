@extends('layouts.app')

@section('title', 'Subjects — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Subjects</h1>
    @if(auth()->user()->hasPermission('subjects.manage'))
        <a href="{{ route('admin.subjects.create') }}" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">New subject</a>
    @endif
</div>

<div class="card erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Name</th>
                    <th>Category</th>
                    <th>Credit-based</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($subjects as $subject)
                    <tr>
                        <td><code>{{ $subject->code }}</code></td>
                        <td>{{ $subject->name_en }}</td>
                        <td>{{ $subject->category?->name_en ?? '—' }}</td>
                        <td>{{ $subject->is_credit_based ? 'Yes' : 'No' }}</td>
                        <td><span class="badge bg-{{ $subject->status === 'active' ? 'success' : 'secondary' }}">{{ $subject->status }}</span></td>
                        <td class="text-end">
                            @if(auth()->user()->hasPermission('subjects.manage'))
                                <a href="{{ route('admin.subjects.edit', $subject) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No subjects found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($subjects->hasPages())
        <div class="card-body border-top">{{ $subjects->links() }}</div>
    @endif
</div>
@endsection
