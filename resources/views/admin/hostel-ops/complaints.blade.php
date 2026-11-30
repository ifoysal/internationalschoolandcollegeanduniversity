@extends('layouts.app')

@section('title', 'Hostel complaints — '.config('app.name'))

@section('content')
@php $canManage = auth()->user()->hasPermission('hostel.services'); @endphp
<div class="row">
    <div class="col-lg-8">
        <h1 class="h4 mb-4">Hostel — Complaints</h1>

        <div class="card erp-card mb-3">
            <div class="card-body py-2">
                <form method="GET" class="row g-2 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label small mb-1">Status</label>
                        <select class="form-select form-select-sm" name="status">
                            <option value="">All</option>
                            @foreach (['open' => 'Open', 'in_progress' => 'In progress', 'resolved' => 'Resolved', 'closed' => 'Closed'] as $v => $l)
                                <option value="{{ $v }}" @selected(request('status') === $v)>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small mb-1">Hostel</label>
                        <select class="form-select form-select-sm" name="hostel">
                            <option value="">All</option>
                            @foreach ($hostels as $h)
                                <option value="{{ $h->id }}" @selected(request('hostel') === $h->id)>{{ $h->code }} — {{ $h->name_en }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2"><button class="btn btn-sm btn-outline-secondary w-100">Filter</button></div>
                </form>
            </div>
        </div>

        <div class="card erp-card">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr><th>Complaint</th><th>Student</th><th>Hostel</th><th>Priority</th><th>Status</th><th>Raised</th><th></th></tr>
                    </thead>
                    <tbody>
                        @forelse ($complaints as $c)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $c->subject }}</div>
                                    @if ($c->description)<div class="text-muted small">{{ \Illuminate\Support\Str::limit($c->description, 80) }}</div>@endif
                                    @if ($c->resolution)<div class="text-success small mt-1">Resolution: {{ \Illuminate\Support\Str::limit($c->resolution, 80) }}</div>@endif
                                </td>
                                <td>{{ $c->student?->user?->profile?->full_name_en ?? '—' }}</td>
                                <td>{{ $c->hostel?->name_en ?? '—' }}</td>
                                <td><span class="badge bg-{{ ['low' => 'secondary', 'normal' => 'info text-dark', 'high' => 'warning text-dark', 'urgent' => 'danger'][$c->priority] ?? 'secondary' }}">{{ ucfirst($c->priority) }}</span></td>
                                <td><span class="badge bg-{{ ['open' => 'danger', 'in_progress' => 'warning text-dark', 'resolved' => 'success', 'closed' => 'secondary'][$c->status] ?? 'secondary' }}">{{ ucfirst(str_replace('_', ' ', $c->status)) }}</span></td>
                                <td class="small">{{ $c->created_at?->format('d M Y') }}<div class="text-muted">{{ $c->raiser?->profile?->full_name_en ?? '—' }}</div></td>
                                <td class="text-end">
                                    @if ($canManage && in_array($c->status, ['open', 'in_progress']))
                                        <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#complaint-{{ $c->id }}">Update</button>
                                    @endif
                                </td>
                            </tr>
                            @if ($canManage && in_array($c->status, ['open', 'in_progress']))
                                <tr class="collapse" id="complaint-{{ $c->id }}">
                                    <td colspan="7" class="bg-light">
                                        <form method="POST" action="{{ route('admin.hostel-ops.complaints.decide', $c) }}" class="row g-2 align-items-end">
                                            @csrf
                                            <div class="col-md-3">
                                                <label class="form-label small mb-1">Decision</label>
                                                <select class="form-select form-select-sm" name="decision" required>
                                                    <option value="in_progress">In progress</option>
                                                    <option value="resolved">Resolved</option>
                                                    <option value="closed">Closed</option>
                                                </select>
                                            </div>
                                            <div class="col-md-7">
                                                <label class="form-label small mb-1">Resolution note</label>
                                                <input type="text" class="form-control form-control-sm" name="resolution" maxlength="2000">
                                            </div>
                                            <div class="col-md-2"><button class="btn btn-sm btn-primary w-100" style="background:var(--erp-teal);border-color:var(--erp-teal)">Save</button></div>
                                        </form>
                                    </td>
                                </tr>
                            @endif
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">No complaints found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($complaints->hasPages())
                <div class="card-body border-top">{{ $complaints->links() }}</div>
            @endif
        </div>
    </div>

    @if ($canManage)
    <div class="col-lg-4">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h2 class="h6 mb-3">Log complaint</h2>
                <form method="POST" action="{{ route('admin.hostel-ops.complaints.store') }}">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label">Hostel *</label>
                        <select class="form-select" name="hostel_id" required>
                            <option value="">— Select hostel —</option>
                            @foreach ($hostels as $h)
                                <option value="{{ $h->id }}">{{ $h->code }} — {{ $h->name_en }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Student (optional)</label>
                        <select class="form-select" name="student_id">
                            <option value="">— General complaint —</option>
                            @foreach ($students as $student)
                                <option value="{{ $student->id }}">{{ $student->student_no }} — {{ $student->user?->profile?->full_name_en ?? '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Subject *</label>
                        <input type="text" class="form-control" name="subject" required maxlength="160">
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" rows="3" maxlength="2000"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Priority</label>
                        <select class="form-select" name="priority">
                            @foreach (['low' => 'Low', 'normal' => 'Normal', 'high' => 'High', 'urgent' => 'Urgent'] as $v => $l)
                                <option value="{{ $v }}" @selected($v === 'normal')>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button class="btn btn-primary btn-sm" style="background:var(--erp-teal);border-color:var(--erp-teal)">Log complaint</button>
                </form>
            </div>
        </div>
    </div>
    @endif
</div>
@endsection
