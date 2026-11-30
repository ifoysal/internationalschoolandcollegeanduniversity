@extends('layouts.app')

@section('title', 'Salary structures — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Salary structures</h1>
    @if(auth()->user()->hasPermission('payroll.manage'))
        <a href="{{ route('admin.salary-structures.create') }}" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">New structure</a>
    @endif
</div>

<div class="card erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>Code</th><th>Name</th><th>Campus</th><th>Components</th><th>Earnings</th><th>Deductions</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
                @forelse ($structures as $s)
                    <tr>
                        <td><code>{{ $s->code }}</code></td>
                        <td>{{ $s->name_en }}</td>
                        <td>{{ $s->campus?->name_en ?? 'All' }}</td>
                        <td>{{ $s->components->count() }}</td>
                        <td>{{ $s->components->where('type', 'earning')->count() }}</td>
                        <td>{{ $s->components->where('type', 'deduction')->count() }}</td>
                        <td><span class="badge {{ $s->status === 'active' ? 'bg-success' : 'bg-secondary' }}">{{ ucfirst($s->status) }}</span></td>
                        <td class="text-end">
                            @if(auth()->user()->hasPermission('payroll.manage'))
                                <a href="{{ route('admin.salary-structures.edit', $s) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                                <form method="POST" action="{{ route('admin.salary-structures.destroy', $s) }}" class="d-inline" onsubmit="return confirm('Remove structure?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">No salary structures.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($structures->hasPages())
        <div class="card-body border-top">{{ $structures->links() }}</div>
    @endif
</div>
@endsection
