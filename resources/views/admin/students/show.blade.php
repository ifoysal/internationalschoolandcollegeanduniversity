@extends('layouts.app')

@section('title', 'Student '.$student->student_no.' — '.config('app.name'))

@section('content')
<x-page-header>
    <x-slot name="heading">
        <div>
            <h1 class="h4 mb-0">{{ $student->profile?->name_en ?? 'Student' }}</h1>
            <div class="text-muted small"><code>{{ $student->student_no }}</code> · {{ ucfirst($student->status) }}</div>
        </div>
    </x-slot>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.students.index') }}" class="btn btn-outline-secondary btn-sm">Back</a>
        @if(auth()->user()->hasPermission('students.manage'))
            <a href="{{ route('admin.students.edit', $student) }}" class="btn btn-outline-secondary btn-sm">Edit</a>
        @endif
    </div>
</x-page-header>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card erp-card mb-4">
            <div class="card-body">
                <h2 class="h6 mb-3">Profile</h2>
                @php $p = $student->profile; @endphp
                <dl class="row mb-0 small">
                    <dt class="col-sm-4">Name (Bangla)</dt><dd class="col-sm-8">{{ $p?->name_bn ?? '—' }}</dd>
                    <dt class="col-sm-4">Father</dt><dd class="col-sm-8">{{ $p?->father_name ?? '—' }}</dd>
                    <dt class="col-sm-4">Mother</dt><dd class="col-sm-8">{{ $p?->mother_name ?? '—' }}</dd>
                    <dt class="col-sm-4">Date of birth</dt><dd class="col-sm-8">{{ $p?->dob?->toDateString() ?? '—' }}</dd>
                    <dt class="col-sm-4">Gender</dt><dd class="col-sm-8">{{ $p?->gender ?? '—' }}</dd>
                    <dt class="col-sm-4">Blood group</dt><dd class="col-sm-8">{{ $p?->blood_group ?? '—' }}</dd>
                    <dt class="col-sm-4">NID</dt><dd class="col-sm-8">{{ $p?->nid_no ?? '—' }}</dd>
                    <dt class="col-sm-4">Admitted</dt><dd class="col-sm-8">{{ $student->admitted_on?->toDateString() ?? '—' }}</dd>
                </dl>
            </div>
        </div>

        <div class="card erp-card mb-4">
            <div class="card-body">
                <h2 class="h6 mb-3">Enrollments</h2>
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Year</th><th>Program</th><th>Class</th><th>Section</th><th>Campus</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse ($student->enrollments as $e)
                            <tr>
                                <td>{{ $e->academicYear?->name }}</td>
                                <td>{{ $e->program?->name_en }}</td>
                                <td>{{ $e->class?->name_en }}</td>
                                <td>{{ $e->section?->name ?? '—' }}</td>
                                <td>{{ $e->campus?->name_en }}</td>
                                <td><span class="badge bg-secondary">{{ $e->status }}</span></td>
                            </tr>
                        @empty
                            <x-table-empty :colspan="6">
                                No enrollments.
                            </x-table-empty>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card erp-card">
            <div class="card-body">
                <h2 class="h6 mb-3">Status history</h2>
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>From</th><th>To</th><th>Reason</th><th>By</th><th>When</th></tr></thead>
                    <tbody>
                        @forelse ($student->statusHistories->sortByDesc('changed_at') as $h)
                            <tr>
                                <td>{{ $h->from_status ?? '—' }}</td>
                                <td>{{ $h->to_status }}</td>
                                <td>{{ $h->reason ?? '—' }}</td>
                                <td>{{ $h->actor?->display_name ?? '—' }}</td>
                                <td>{{ $h->changed_at->format('d M Y H:i') }}</td>
                            </tr>
                        @empty
                            <x-table-empty :colspan="5">
                                No history.
                            </x-table-empty>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        @if(session('temp_password'))
            <div class="alert alert-warning py-2 small">
                Temporary password: <code>{{ session('temp_password') }}</code> — share it securely; the user must change it at first login.
            </div>
        @endif

        @if(auth()->user()->hasPermission('students.manage'))
            <div class="card erp-card mb-4">
                <div class="card-body">
                    <h2 class="h6 mb-3">Student portal account</h2>
                    @if ($student->user_id)
                        <p class="small mb-0">
                            Linked to user <a href="{{ route('admin.users.show', $student->user_id) }}"><code>{{ \Illuminate\Support\Str::limit($student->user_id, 8, '') }}</code></a>
                            ({{ $student->user?->phone ?? $student->user?->email ?? 'no contact' }}).
                        </p>
                    @else
                        <form method="POST" action="{{ route('admin.students.portal-account.store', $student) }}">
                            @csrf
                            <div class="row g-2">
                                <div class="col-6"><input type="text" class="form-control form-control-sm" name="phone" placeholder="Phone" value="{{ old('phone') }}"></div>
                                <div class="col-6"><input type="email" class="form-control form-control-sm" name="email" placeholder="Email" value="{{ old('email') }}"></div>
                                <div class="col-6"><input type="text" class="form-control form-control-sm" name="full_name_en" placeholder="Full name (optional)" value="{{ $student->profile?->name_en }}"></div>
                                <div class="col-6"><input type="text" class="form-control form-control-sm" name="password" placeholder="Temp password (auto if blank)"></div>
                            </div>
                            <button class="btn btn-sm btn-primary mt-2">Create portal login</button>
                            <div class="form-text">Phone or email is required. A random password is generated when left blank.</div>
                        </form>
                    @endif
                </div>
            </div>
        @endif

        <div class="card erp-card mb-4">
            <div class="card-body">
                <h2 class="h6 mb-3">Guardians</h2>
                <table class="table table-sm align-middle mb-3">
                    <thead><tr><th>Name</th><th>Relation</th><th>Phone</th><th>Flags</th><th>Portal</th></tr></thead>
                    <tbody>
                        @forelse ($student->guardians as $g)
                            <tr>
                                <td>{{ $g->name }}</td>
                                <td>{{ $g->pivot->relation }}</td>
                                <td>{{ $g->phone }}</td>
                                <td class="small">
                                    @if($g->pivot->is_primary) <span class="badge bg-primary">primary</span> @endif
                                    @if($g->pivot->is_emergency) <span class="badge bg-warning text-dark">emergency</span> @endif
                                    @if($g->pivot->can_pay) <span class="badge bg-success">can pay</span> @endif
                                </td>
                                <td class="small">
                                    @if ($g->user_id)
                                        <span class="badge bg-success">linked</span>
                                    @elseif(auth()->user()->hasPermission('students.manage'))
                                        <form method="POST" action="{{ route('admin.students.guardians.portal-account.store', [$student, $g]) }}" class="d-flex gap-1">
                                            @csrf
                                            <input type="hidden" name="phone" value="{{ $g->phone }}">
                                            <input type="hidden" name="email" value="{{ $g->email }}">
                                            <input type="text" class="form-control form-control-sm" name="password" placeholder="Temp pwd" style="width:90px">
                                            <button class="btn btn-sm btn-outline-primary">Create</button>
                                        </form>
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <x-table-empty :colspan="5">
                                No guardians linked.
                            </x-table-empty>
                        @endforelse
                    </tbody>
                </table>

                @if(auth()->user()->hasPermission('students.manage'))
                    @if ($errors->any())
                        <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                    @endif
                    <form method="POST" action="{{ route('admin.students.guardians.store', $student) }}" class="border-top pt-3">
                        @csrf
                        <div class="row g-2">
                            <div class="col-12"><input type="text" class="form-control form-control-sm" name="guardian_name" placeholder="Guardian name *" required></div>
                            <div class="col-6"><input type="text" class="form-control form-control-sm" name="guardian_phone" placeholder="Phone *" required></div>
                            <div class="col-6">
                                <select class="form-select form-select-sm" name="relation" required>
                                    @foreach (['father' => 'Father', 'mother' => 'Mother', 'guardian' => 'Guardian', 'brother' => 'Brother', 'sister' => 'Sister', 'other' => 'Other'] as $v => $l)
                                        <option value="{{ $v }}">{{ $l }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12"><input type="email" class="form-control form-control-sm" name="guardian_email" placeholder="Email"></div>
                            <div class="col-12"><input type="text" class="form-control form-control-sm" name="guardian_occupation" placeholder="Occupation"></div>
                            <div class="col-4 form-check ms-2"><input class="form-check-input" type="checkbox" name="is_primary" value="1" id="gp"><label class="form-check-label small" for="gp">Primary</label></div>
                            <div class="col-4 form-check"><input class="form-check-input" type="checkbox" name="is_emergency" value="1" id="ge"><label class="form-check-label small" for="ge">Emergency</label></div>
                            <div class="col-4 form-check"><input class="form-check-input" type="checkbox" name="can_pay" value="1" id="gc"><label class="form-check-label small" for="gc">Can pay</label></div>
                        </div>
                        <button class="btn btn-sm btn-primary mt-2">Link guardian</button>
                    </form>
                @endif
            </div>
        </div>

        <div class="card erp-card mb-4">
            <div class="card-body">
                <h2 class="h6 mb-3">Addresses</h2>
                <ul class="list-unstyled small mb-3">
                    @forelse ($student->addresses as $a)
                        <li class="mb-1">
                            <span class="badge bg-light text-dark border">{{ ucfirst($a->type) }}</span>
                            {{ collect([$a->upazila?->name_en, $a->district?->name_en, $a->division?->name_en])->filter()->implode(', ') }}
                            @if($a->line) — {{ $a->line }} @endif
                        </li>
                    @empty
                        <li class="text-muted">No addresses.</li>
                    @endforelse
                </ul>
                @if(auth()->user()->hasPermission('students.manage'))
                    <form method="POST" action="{{ route('admin.students.addresses.store', $student) }}" class="border-top pt-2">
                        @csrf
                        <div class="row g-2">
                            <div class="col-4">
                                <select name="type" class="form-select form-select-sm" required>
                                    @foreach (['present' => 'Present', 'permanent' => 'Permanent', 'correspondence' => 'Correspondence'] as $v => $l)
                                        <option value="{{ $v }}">{{ $l }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-4"><select name="division_id" class="form-select form-select-sm"><option value="">Division</option>@foreach($divisions as $d)<option value="{{ $d->id }}">{{ $d->name_en }}</option>@endforeach</select></div>
                            <div class="col-4"><select name="district_id" class="form-select form-select-sm"><option value="">District</option>@foreach($districts as $d)<option value="{{ $d->id }}" data-division="{{ $d->division_id }}">{{ $d->name_en }}</option>@endforeach</select></div>
                            <div class="col-8"><select name="upazila_id" class="form-select form-select-sm"><option value="">Upazila</option>@foreach($upazilas as $u)<option value="{{ $u->id }}" data-district="{{ $u->district_id }}">{{ $u->name_en }}</option>@endforeach</select></div>
                            <div class="col-4"><input type="text" name="line" class="form-control form-control-sm" placeholder="Address line"></div>
                        </div>
                        <button class="btn btn-sm btn-outline-primary mt-2">Add address</button>
                    </form>
                @endif
            </div>
        </div>

        <div class="card erp-card mb-4">
            <div class="card-body">
                <h2 class="h6 mb-3">Identifiers</h2>
                <ul class="list-unstyled small mb-3">
                    @forelse ($student->identifiers as $i)
                        <li><span class="badge bg-light text-dark border">{{ strtoupper($i->type) }}</span> {{ $i->value }}</li>
                    @empty
                        <li class="text-muted">No identifiers.</li>
                    @endforelse
                </ul>
                @if(auth()->user()->hasPermission('students.manage'))
                    <form method="POST" action="{{ route('admin.students.identifiers.store', $student) }}" class="border-top pt-2 d-flex gap-2">
                        @csrf
                        <input type="text" name="type" class="form-control form-control-sm" style="max-width:140px" placeholder="Type (nid, birth_reg…)" required>
                        <input type="text" name="value" class="form-control form-control-sm" placeholder="Value *" required>
                        <button class="btn btn-sm btn-outline-primary text-nowrap">Add</button>
                    </form>
                @endif
            </div>
        </div>

        <div class="card erp-card mb-4">
            <div class="card-body">
                <h2 class="h6 mb-3">Previous education</h2>
                <ul class="list-unstyled small mb-3">
                    @forelse ($student->previousEducation as $e)
                        <li>{{ $e->institution_name }}@if($e->level) — {{ $e->level }}@endif @if($e->result) ({{ $e->result }})@endif @if($e->year) [{{ $e->year }}]@endif</li>
                    @empty
                        <li class="text-muted">None recorded.</li>
                    @endforelse
                </ul>
                @if(auth()->user()->hasPermission('students.manage'))
                    <form method="POST" action="{{ route('admin.students.previous-education.store', $student) }}" class="border-top pt-2 row g-2">
                        @csrf
                        <div class="col-12"><input type="text" name="institution_name" class="form-control form-control-sm" placeholder="Institution *" required></div>
                        <div class="col-4"><input type="text" name="level" class="form-control form-control-sm" placeholder="Level"></div>
                        <div class="col-4"><input type="text" name="result" class="form-control form-control-sm" placeholder="Result"></div>
                        <div class="col-4"><input type="number" name="year" class="form-control form-control-sm" placeholder="Year"></div>
                        <div class="col-12"><button class="btn btn-sm btn-outline-primary">Add</button></div>
                    </form>
                @endif
            </div>
        </div>

        <div class="card erp-card mb-4">
            <div class="card-body">
                <h2 class="h6 mb-3">Transfers</h2>
                <ul class="list-unstyled small mb-3">
                    @forelse ($student->transfers->sortByDesc('created_at') as $t)
                        <li class="mb-1 d-flex justify-content-between align-items-center">
                            <span>
                                {{ $t->fromEnrollment?->campus?->name_en ?? '—' }} → {{ $t->toCampus?->name_en }}
                                @if($t->toProgram) ({{ $t->toProgram->name_en }}) @endif
                            </span>
                            <span>
                                <span class="badge text-bg-{{ $t->status === 'completed' ? 'success' : ($t->status === 'rejected' ? 'danger' : 'warning') }}">{{ ucfirst($t->status) }}</span>
                                @if(in_array($t->status, ['requested', 'pending']) && auth()->user()->hasPermission('students.manage'))
                                    <form method="POST" action="{{ route('admin.students.transfers.update', [$student, $t]) }}" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="decision" value="approved">
                                        <button class="btn btn-sm btn-success py-0">Approve</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.students.transfers.update', [$student, $t]) }}" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="decision" value="rejected">
                                        <button class="btn btn-sm btn-outline-danger py-0">Reject</button>
                                    </form>
                                @endif
                            </span>
                        </li>
                    @empty
                        <li class="text-muted">No transfers.</li>
                    @endforelse
                </ul>
                @if(auth()->user()->hasPermission('students.manage') && $student->enrollments->isNotEmpty())
                    <form method="POST" action="{{ route('admin.students.transfers.store', $student) }}" class="border-top pt-2 row g-2">
                        @csrf
                        <div class="col-12">
                            <select name="from_enrollment_id" class="form-select form-select-sm" required>
                                <option value="">From enrollment…</option>
                                @foreach($student->enrollments->where('status', 'active') as $e)
                                    <option value="{{ $e->id }}">{{ $e->academicYear?->name }} — {{ $e->campus?->name_en }} / {{ $e->program?->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <select name="to_campus_id" class="form-select form-select-sm" required>
                                <option value="">To campus…</option>
                                @foreach($campuses as $c)
                                    <option value="{{ $c->id }}">{{ $c->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12"><button class="btn btn-sm btn-outline-primary">Request transfer</button></div>
                    </form>
                @endif
            </div>
        </div>

        <div class="card erp-card">
            <div class="card-body">
                <h2 class="h6 mb-3">Medical records</h2>
                @forelse ($student->medicalRecords->sortByDesc('created_at') as $m)
                    <div class="small mb-2 pb-2 border-bottom">
                        @if($m->allergies)<div><strong>Allergies:</strong> {{ $m->allergies }}</div>@endif
                        @if($m->conditions)<div><strong>Conditions:</strong> {{ $m->conditions }}</div>@endif
                        @if($m->medications)<div><strong>Medications:</strong> {{ $m->medications }}</div>@endif
                        @if($m->notes)<div class="text-muted">{{ $m->notes }}</div>@endif
                        <div class="text-muted">{{ $m->created_at->format('d M Y') }}</div>
                    </div>
                @empty
                    <p class="text-muted small">No medical records.</p>
                @endforelse
                @if(auth()->user()->hasPermission('students.manage'))
                    <form method="POST" action="{{ route('admin.students.medical-records.store', $student) }}" class="border-top pt-2 row g-2">
                        @csrf
                        <div class="col-6"><input type="text" name="allergies" class="form-control form-control-sm" placeholder="Allergies"></div>
                        <div class="col-6"><input type="text" name="conditions" class="form-control form-control-sm" placeholder="Conditions"></div>
                        <div class="col-12"><input type="text" name="medications" class="form-control form-control-sm" placeholder="Medications"></div>
                        <div class="col-12"><textarea name="notes" class="form-control form-control-sm" rows="2" placeholder="Notes"></textarea></div>
                        <div class="col-12"><button class="btn btn-sm btn-outline-primary">Add record</button></div>
                    </form>
                @endif
            </div>
        </div>

        <div class="card erp-card">
            <div class="card-body">
                <h2 class="h6 mb-3">Documents</h2>
                @forelse ($student->documents->sortByDesc('created_at') as $doc)
                    <div class="small mb-2 pb-2 border-bottom d-flex justify-content-between align-items-center">
                        <span>
                            @if($doc->file)
                                <a href="{{ route('admin.student-documents.download', $doc) }}">{{ $doc->type }}</a>
                            @else
                                {{ $doc->type }}
                            @endif
                            @if($doc->verified_at)<span class="badge bg-success-subtle text-success">verified</span>@endif
                        </span>
                        <span class="d-flex align-items-center gap-2">
                            @if(auth()->user()->hasPermission('students.manage'))
                                @if($doc->verified_at)
                                    <form method="POST" action="{{ route('admin.students.documents.unverify', [$student, $doc]) }}">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-secondary py-0">Unverify</button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('admin.students.documents.verify', [$student, $doc]) }}">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-success py-0">Verify</button>
                                    </form>
                                @endif
                            @endif
                            <span class="text-muted">{{ $doc->created_at->format('d M Y') }}</span>
                        </span>
                    </div>
                @empty
                    <p class="text-muted small">No documents uploaded.</p>
                @endforelse
                @if(auth()->user()->hasPermission('students.manage'))
                    <form method="POST" action="{{ route('admin.students.documents.store', $student) }}" enctype="multipart/form-data" class="row g-2 mt-2">
                        @csrf
                        <div class="col-5">
                            <input type="text" name="type" class="form-control form-control-sm" placeholder="Type (e.g. nid, birth_certificate)" required>
                        </div>
                        <div class="col-5">
                            <input type="file" name="file" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png,.webp" required>
                        </div>
                        <div class="col-2">
                            <button class="btn btn-sm btn-outline-primary w-100">Upload</button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
