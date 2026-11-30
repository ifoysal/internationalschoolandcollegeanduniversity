@extends('layouts.app')

@section('title', 'Class routines — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Class routines</h1>
    @if(auth()->user()->hasPermission('teaching.manage'))
        <a href="{{ route('admin.routines.create') }}" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">New routine</a>
    @endif
</div>

<div class="card erp-card">
    <div class="card-body border-bottom">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label mb-1">Academic year</label>
                <select class="form-select" name="academic_year_id">
                    <option value="">All years</option>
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
                <tr>
                    <th>Name</th>
                    <th>Campus</th>
                    <th>Year</th>
                    <th>Class</th>
                    <th>Section</th>
                    <th>Periods</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($routines as $r)
                    <tr>
                        <td>{{ $r->name }}</td>
                        <td>{{ $r->campus?->name_en }}</td>
                        <td>{{ $r->academicYear?->name }}</td>
                        <td>{{ $r->section?->class?->name_en }}</td>
                        <td>{{ $r->section?->name }}</td>
                        <td>{{ $r->periods->count() }}</td>
                        <td class="text-end">
                            <a href="{{ route('admin.routines.show', $r) }}" class="btn btn-sm btn-outline-secondary">Open</a>
                            @if(auth()->user()->hasPermission('teaching.manage'))
                                <a href="{{ route('admin.routines.edit', $r) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No class routines found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($routines->hasPages())
        <div class="card-body border-top">{{ $routines->links() }}</div>
    @endif
</div>
@endsection
