@extends('layouts.app')

@section('title', 'Course registrations — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Course registrations</h1>
    @if(auth()->user()->hasPermission('enrollments.manage'))
        <a href="{{ route('admin.course-registrations.create') }}" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Register courses</a>
    @endif
</div>

<div class="card erp-card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-md-5">
                <select class="form-select" name="term_id">
                    <option value="">All terms</option>
                    @foreach ($terms as $term)
                        <option value="{{ $term->id }}" @selected(request('term_id') === $term->id)>{{ $term->academicYear?->name }} — {{ $term->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <select class="form-select" name="status">
                    <option value="">All statuses</option>
                    @foreach ($statuses as $s)
                        <option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <button class="btn btn-outline-primary btn-sm">Filter</button>
            </div>
        </form>
    </div>
</div>

<div class="card erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Campus</th>
                    <th>Term</th>
                    <th>Subject</th>
                    <th>Credits</th>
                    <th>Status</th>
                    @if(auth()->user()->hasPermission('enrollments.manage'))<th></th>@endif
                </tr>
            </thead>
            <tbody>
                @forelse ($registrations as $reg)
                    <tr>
                        <td>{{ $reg->enrollment?->student?->profile?->name_en ?? '—' }}</td>
                        <td>{{ $reg->enrollment?->campus?->name_en }}</td>
                        <td>{{ $reg->term?->academicYear?->name }} — {{ $reg->term?->name }}</td>
                        <td>{{ $reg->subject?->name_en }} <span class="text-muted small">({{ $reg->subject?->code }})</span></td>
                        <td>{{ $reg->credits }}</td>
                        <td><span class="badge bg-{{ $reg->status === 'registered' ? 'success' : 'secondary' }}-subtle text-{{ $reg->status === 'registered' ? 'success' : 'secondary' }}">{{ $reg->status }}</span></td>
                        @if(auth()->user()->hasPermission('enrollments.manage'))
                            <td class="text-end">
                                @if($reg->status === 'registered')
                                    <form method="POST" action="{{ route('admin.course-registrations.status', $reg) }}" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="status" value="dropped">
                                        <button class="btn btn-sm btn-outline-danger">Drop</button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('admin.course-registrations.status', $reg) }}" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="status" value="registered">
                                        <button class="btn btn-sm btn-outline-success">Restore</button>
                                    </form>
                                @endif
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No course registrations found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($registrations->hasPages())
        <div class="card-body border-top">{{ $registrations->links() }}</div>
    @endif
</div>
@endsection
