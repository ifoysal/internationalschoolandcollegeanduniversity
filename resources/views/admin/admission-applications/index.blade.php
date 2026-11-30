@extends('layouts.app')

@section('title', 'Admission applications — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Admission applications</h1>
    @if(auth()->user()->hasPermission('admissions.manage') && $openCirculars->isNotEmpty())
        <button class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)" data-bs-toggle="modal" data-bs-target="#newApplicationModal">Record application</button>
    @endif
</div>

@if (session('status'))
    <div class="alert alert-success py-2">{{ session('status') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
@endif

<div class="card erp-card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-md-4">
                <input type="text" class="form-control" name="q" value="{{ request('q') }}" placeholder="Search name, phone or reference">
            </div>
            <div class="col-md-3">
                <select class="form-select" name="session_id">
                    <option value="">All sessions</option>
                    @foreach ($sessions as $s)
                        <option value="{{ $s->id }}" @selected(request('session_id') === $s->id)>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <select class="form-select" name="status">
                    <option value="">All statuses</option>
                    @foreach ($statuses as $st)
                        <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <button class="btn btn-outline-primary btn-sm">Filter</button>
            </div>
        </form>
    </div>
</div>

<div class="card erp-card">
    <div class="card-body p-0">
        <table class="table table-hover mb-0 align-middle">
            <thead><tr>
                <th>Reference</th><th>Applicant</th><th>Guardian phone</th><th>Session</th><th>Program</th><th>Status</th><th>Applied</th><th></th>
            </tr></thead>
            <tbody>
            @forelse ($applications as $a)
                <tr>
                    <td><code>{{ $a->reference }}</code></td>
                    <td>
                        <a href="{{ route('admin.admission-applications.show', $a) }}">{{ $a->applicant_name }}</a>
                        @if($a->duplicate_flag)<span class="badge text-bg-danger ms-1">Duplicate</span>@endif
                    </td>
                    <td>{{ $a->guardian_phone }}</td>
                    <td>{{ $a->session?->name }}</td>
                    <td>{{ $a->circular?->program?->name_en ?? '—' }}</td>
                    <td><span class="badge text-bg-{{ in_array($a->status, ['approved', 'enrolled']) ? 'success' : (in_array($a->status, ['rejected', 'withdrawn']) ? 'danger' : 'info') }}">{{ ucfirst(str_replace('_', ' ', $a->status)) }}</span></td>
                    <td>{{ $a->created_at->format('d M Y') }}</td>
                    <td></td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-muted py-4">No applications found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $applications->links() }}</div>

@if(auth()->user()->hasPermission('admissions.manage') && $openCirculars->isNotEmpty())
<div class="modal fade" id="newApplicationModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('admin.admission-applications.store') }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Record application</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Open circular</label>
                        <select name="circular_id" class="form-select" required>
                            <option value="">Select…</option>
                            @foreach ($openCirculars as $c)
                                <option value="{{ $c->id }}" @selected(old('circular_id') === $c->id)>
                                    {{ $c->session?->name }} — {{ $c->program?->name_en }} ({{ $c->session?->campus?->name_en }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Applicant name</label>
                        <input type="text" name="applicant_name" class="form-control" required value="{{ old('applicant_name') }}">
                    </div>
                    <div class="row g-3">
                        <div class="col-6">
                            <label class="form-label">Date of birth</label>
                            <input type="date" name="applicant_dob" class="form-control" value="{{ old('applicant_dob') }}">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Guardian phone</label>
                            <input type="text" name="guardian_phone" class="form-control" required value="{{ old('guardian_phone') }}">
                        </div>
                    </div>
                    <div class="mt-3">
                        <label class="form-label">Guardian name</label>
                        <input type="text" name="guardian_name" class="form-control" value="{{ old('guardian_name') }}">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection
