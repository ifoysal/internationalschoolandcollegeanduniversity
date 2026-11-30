@extends('layouts.app')

@section('title', 'Application '.$application->reference.' — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 mb-1">{{ $application->applicant_name }}</h1>
        <div class="text-muted small">
            <code>{{ $application->reference }}</code> · {{ $application->session?->name }} · {{ $application->circular?->program?->name_en }}
        </div>
    </div>
    <span class="badge text-bg-{{ in_array($application->status, ['approved', 'enrolled']) ? 'success' : (in_array($application->status, ['rejected', 'withdrawn']) ? 'danger' : 'info') }} fs-6">
        {{ ucfirst(str_replace('_', ' ', $application->status)) }}
    </span>
</div>

@if (session('status'))
    <div class="alert alert-success py-2">{{ session('status') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
@endif

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card erp-card mb-4">
            <div class="card-header fw-semibold">Applicant details</div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-4">Date of birth</dt><dd class="col-sm-8">{{ $application->applicant_dob?->format('d M Y') ?? '—' }}</dd>
                    <dt class="col-sm-4">Guardian name</dt><dd class="col-sm-8">{{ $application->guardian_name ?? '—' }}</dd>
                    <dt class="col-sm-4">Guardian phone</dt><dd class="col-sm-8">{{ $application->guardian_phone }}</dd>
                    <dt class="col-sm-4">Campus</dt><dd class="col-sm-8">{{ $application->session?->campus?->name_en }}</dd>
                    <dt class="col-sm-4">Academic year</dt><dd class="col-sm-8">{{ $application->session?->academicYear?->name }}</dd>
                    <dt class="col-sm-4">Class</dt><dd class="col-sm-8">{{ $application->circular?->class?->name ?? '—' }}</dd>
                    <dt class="col-sm-4">Seats / Fee</dt><dd class="col-sm-8">{{ $application->circular?->seats ?? '—' }} / {{ $application->circular?->fee_poisha !== null ? number_format($application->circular->fee_poisha / 100, 2) : '—' }} BDT</dd>
                    <dt class="col-sm-4">Duplicate flag</dt><dd class="col-sm-8">{{ $application->duplicate_flag ? 'Yes' : 'No' }}</dd>
                    <dt class="col-sm-4">Linked student</dt><dd class="col-sm-8">
                        @if ($application->student)
                            <a href="{{ route('admin.students.show', $application->student) }}">{{ $application->student->student_no ?? $application->student->id }}</a>
                        @else — @endif
                    </dd>
                </dl>
            </div>
        </div>

        <div class="card erp-card">
            <div class="card-header fw-semibold">Reviews ({{ $application->reviews->count() }})</div>
            <ul class="list-group list-group-flush">
                @forelse ($application->reviews->sortByDesc('reviewed_at') as $r)
                    <li class="list-group-item">
                        <div class="d-flex justify-content-between">
                            <span class="badge text-bg-{{ $r->decision === 'approved' || $r->decision === 'shortlisted' ? 'success' : ($r->decision === 'rejected' ? 'danger' : 'warning') }}">{{ ucfirst($r->decision) }}</span>
                            <small class="text-muted">{{ $r->reviewed_at?->format('d M Y H:i') }} · {{ $r->reviewer?->name ?? 'system' }}</small>
                        </div>
                        @if ($r->note)<div class="small mt-1">{{ $r->note }}</div>@endif
                    </li>
                @empty
                    <li class="list-group-item text-muted">No reviews yet.</li>
                @endforelse
            </ul>
        </div>
    </div>

    <div class="col-lg-5">
        @if(auth()->user()->hasPermission('admissions.manage'))
        <div class="card erp-card mb-4">
            <div class="card-header fw-semibold">Update status</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.admission-applications.status', $application) }}" class="d-flex gap-2">
                    @csrf
                    <select name="status" class="form-select">
                        @foreach ($statuses as $st)
                            <option value="{{ $st }}" @selected($application->status === $st)>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                        @endforeach
                    </select>
                    <button class="btn btn-primary text-nowrap" style="background:var(--erp-teal);border-color:var(--erp-teal)">Set</button>
                </form>
            </div>
        </div>

        <div class="card erp-card">
            <div class="card-header fw-semibold">Add review</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.admission-applications.reviews.store', $application) }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Decision</label>
                        <select name="decision" class="form-select" required>
                            @foreach (['approved', 'rejected', 'hold', 'shortlisted'] as $d)
                                <option value="{{ $d }}">{{ ucfirst($d) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Note</label>
                        <textarea name="note" class="form-control" rows="3"></textarea>
                    </div>
                    <button class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Record review</button>
                </form>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection
