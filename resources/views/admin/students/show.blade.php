@extends('layouts.app')

@section('title', 'Student '.$student->student_no.' — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 mb-0">{{ $student->profile?->name_en ?? 'Student' }}</h1>
        <div class="text-muted small"><code>{{ $student->student_no }}</code> · {{ ucfirst($student->status) }}</div>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.students.index') }}" class="btn btn-outline-secondary btn-sm">Back</a>
        @if(auth()->user()->hasPermission('students.manage'))
            <a href="{{ route('admin.students.edit', $student) }}" class="btn btn-outline-secondary btn-sm">Edit</a>
        @endif
    </div>
</div>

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
                            <tr><td colspan="6" class="text-muted text-center py-3">No enrollments.</td></tr>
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
                                <td>{{ $h->actor?->name ?? '—' }}</td>
                                <td>{{ $h->changed_at->format('d M Y H:i') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-muted text-center py-3">No history.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card erp-card mb-4">
            <div class="card-body">
                <h2 class="h6 mb-3">Guardians</h2>
                <table class="table table-sm align-middle mb-3">
                    <thead><tr><th>Name</th><th>Relation</th><th>Phone</th><th>Flags</th></tr></thead>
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
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-muted text-center py-3">No guardians linked.</td></tr>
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
                        <button class="btn btn-sm btn-primary mt-2" style="background:var(--erp-teal);border-color:var(--erp-teal)">Link guardian</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
