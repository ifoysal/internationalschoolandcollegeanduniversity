@extends('layouts.app')

@section('title', 'Fee structures — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Fee structures</h1>
    @if(auth()->user()->hasPermission('fees.manage'))
        <a href="{{ route('admin.fee-structures.create') }}" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">New structure</a>
    @endif
</div>

<div class="card erp-card">
    <div class="card-body border-bottom">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label mb-1">Campus</label>
                <select class="form-select" name="campus_id">
                    <option value="">All</option>
                    @foreach ($campuses as $c)
                        <option value="{{ $c->id }}" @selected(request('campus_id') === $c->id)>{{ $c->name_en }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label mb-1">Academic year</label>
                <select class="form-select" name="academic_year_id">
                    <option value="">All</option>
                    @foreach ($academicYears as $y)
                        <option value="{{ $y->id }}" @selected(request('academic_year_id') === $y->id)>{{ $y->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto"><button class="btn btn-outline-secondary">Filter</button></div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>Name</th><th>Campus</th><th>Year</th><th>Program / Class</th><th>Items</th><th>Total</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
                @forelse ($structures as $s)
                    <tr>
                        <td class="fw-semibold">{{ $s->name }}</td>
                        <td>{{ $s->campus?->name_en }}</td>
                        <td>{{ $s->academicYear?->name }}</td>
                        <td>{{ $s->program?->name_en ?? '—' }}{{ $s->class ? ' / '.$s->class->name_en : '' }}</td>
                        <td>{{ $s->items->count() }}</td>
                        <td>৳{{ number_format($s->items->sum('amount_poisha') / 100, 2) }}</td>
                        <td><span class="badge {{ ['draft' => 'bg-secondary', 'active' => 'bg-success', 'closed' => 'bg-dark'][$s->status] ?? 'bg-secondary' }}">{{ ucfirst($s->status) }}</span></td>
                        <td class="text-end">
                            @if(auth()->user()->hasPermission('fees.manage'))
                                <a href="{{ route('admin.fee-structures.edit', $s) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                                <form method="POST" action="{{ route('admin.fee-structures.destroy', $s) }}" class="d-inline" onsubmit="return confirm('Remove this structure?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">No fee structures found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($structures->hasPages())
        <div class="card-body border-top">{{ $structures->links() }}</div>
    @endif
</div>
@endsection
