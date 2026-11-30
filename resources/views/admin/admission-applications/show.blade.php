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

        @if($application->session?->testSchedules?->isNotEmpty())
        <div class="card erp-card mb-4">
            <div class="card-header fw-semibold">Test results</div>
            <div class="card-body">
                @foreach($application->session->testSchedules->sortBy('test_date') as $t)
                    @php $res = $application->testResults->firstWhere('schedule_id', $t->id); @endphp
                    <form method="POST" action="{{ route('admin.admission-applications.test-results.store', $application) }}" class="row g-2 align-items-end mb-2">
                        @csrf
                        <input type="hidden" name="schedule_id" value="{{ $t->id }}">
                        <div class="col-5">
                            <label class="form-label small mb-0">{{ $t->name }} <span class="text-muted">({{ $t->test_date?->format('d M') }}, /{{ $t->max_marks }})</span></label>
                        </div>
                        <div class="col-3">
                            <input type="number" step="0.01" name="marks" class="form-control form-control-sm" placeholder="Marks" value="{{ $res?->marks }}">
                        </div>
                        <div class="col-4">
                            <select name="result" class="form-select form-select-sm">
                                <option value="">—</option>
                                @foreach (['pass', 'fail', 'absent'] as $r)
                                    <option value="{{ $r }}" @selected($res?->result === $r)>{{ ucfirst($r) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12"><button class="btn btn-sm btn-outline-primary">Save</button></div>
                    </form>
                @endforeach
            </div>
        </div>
        @endif

        <div class="card erp-card mb-4">
            <div class="card-header fw-semibold">Interviews ({{ $application->interviews->count() }})</div>
            <ul class="list-group list-group-flush">
                @forelse($application->interviews->sortByDesc('interviewed_at') as $i)
                    <li class="list-group-item py-2">
                        <div class="d-flex justify-content-between">
                            <span>{{ $i->panel ?? 'Panel' }}@if($i->score !== null) — <strong>{{ $i->score }}</strong>@endif</span>
                            <small class="text-muted">{{ $i->interviewed_at?->format('d M Y') }}</small>
                        </div>
                        @if($i->notes)<div class="small text-muted">{{ $i->notes }}</div>@endif
                    </li>
                @empty
                    <li class="list-group-item text-muted py-2">No interviews yet.</li>
                @endforelse
            </ul>
            <div class="card-body border-top">
                <form method="POST" action="{{ route('admin.admission-applications.interviews.store', $application) }}" class="row g-2">
                    @csrf
                    <div class="col-5"><input type="text" name="panel" class="form-control form-control-sm" placeholder="Panel"></div>
                    <div class="col-3"><input type="number" step="0.01" name="score" class="form-control form-control-sm" placeholder="Score"></div>
                    <div class="col-4"><input type="text" name="notes" class="form-control form-control-sm" placeholder="Notes"></div>
                    <div class="col-12"><button class="btn btn-sm btn-outline-primary">Record interview</button></div>
                </form>
            </div>
        </div>

        <div class="card erp-card mb-4">
            <div class="card-header fw-semibold">Offers &amp; waitlist</div>
            <ul class="list-group list-group-flush">
                @forelse($application->offers->sortByDesc('created_at') as $o)
                    <li class="list-group-item py-2 d-flex justify-content-between align-items-center">
                        <span>Offer — <span class="badge text-bg-{{ $o->status === 'accepted' ? 'success' : ($o->status === 'declined' ? 'danger' : 'info') }}">{{ ucfirst($o->status) }}</span>
                            @if($o->expires_at) <small class="text-muted">expires {{ $o->expires_at->format('d M Y') }}</small>@endif
                        </span>
                        @if($o->status === 'sent')
                            <span class="d-flex gap-1">
                                <form method="POST" action="{{ route('admin.admission-applications.offers.respond', [$application, $o]) }}">
                                    @csrf
                                    <input type="hidden" name="response" value="accepted">
                                    <button class="btn btn-sm btn-success">Accept</button>
                                </form>
                                <form method="POST" action="{{ route('admin.admission-applications.offers.respond', [$application, $o]) }}">
                                    @csrf
                                    <input type="hidden" name="response" value="declined">
                                    <button class="btn btn-sm btn-outline-danger">Decline</button>
                                </form>
                            </span>
                        @endif
                    </li>
                @empty
                    <li class="list-group-item text-muted py-2">No offers.</li>
                @endforelse
                @foreach($application->waitlistEntries as $w)
                    <li class="list-group-item py-2">
                        Waitlist — position {{ $w->position ?? '—' }} <span class="badge text-bg-warning">{{ ucfirst($w->status) }}</span>
                    </li>
                @endforeach
            </ul>
            <div class="card-body border-top d-flex gap-2">
                <form method="POST" action="{{ route('admin.admission-applications.offers.store', $application) }}" class="d-flex gap-2 flex-grow-1">
                    @csrf
                    <input type="date" name="expires_at" class="form-control form-control-sm" title="Offer expiry">
                    <button class="btn btn-sm btn-primary text-nowrap" style="background:var(--erp-teal);border-color:var(--erp-teal)">Send offer</button>
                </form>
                <form method="POST" action="{{ route('admin.admission-applications.waitlist.store', $application) }}" class="d-flex gap-2">
                    @csrf
                    <input type="number" name="position" min="1" class="form-control form-control-sm" style="width:80px" placeholder="Pos">
                    <button class="btn btn-sm btn-outline-warning text-nowrap">Waitlist</button>
                </form>
            </div>
        </div>

        @if(! $application->student_id)
        <div class="card erp-card">
            <div class="card-header fw-semibold">Convert to student</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.admission-applications.convert', $application) }}">
                    @csrf
                    <div class="row g-2">
                        <div class="col-7">
                            <label class="form-label">Student no</label>
                            <input type="text" name="student_no" class="form-control form-control-sm" required placeholder="e.g. STU-2026-0001">
                        </div>
                        <div class="col-5">
                            <label class="form-label">Admitted on</label>
                            <input type="date" name="admitted_on" class="form-control form-control-sm">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Guardian relation</label>
                            <select name="guardian_relation" class="form-select form-select-sm">
                                @foreach (['father', 'mother', 'guardian'] as $r)
                                    <option value="{{ $r }}">{{ ucfirst($r) }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <button class="btn btn-sm btn-primary mt-2" style="background:var(--erp-teal);border-color:var(--erp-teal)">Create student record</button>
                </form>
            </div>
        </div>
        @endif
        @endif
    </div>
</div>
@endsection
