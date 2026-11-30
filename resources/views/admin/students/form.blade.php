@extends('layouts.app')

@section('title', ($student ? 'Edit' : 'New').' student — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h1 class="h5 mb-4">{{ $student ? 'Edit student' : 'New student' }}</h1>

                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif

                @php $p = $student?->profile; @endphp
                <form method="POST" action="{{ $student ? route('admin.students.update', $student) : route('admin.students.store') }}">
                    @csrf
                    @if ($student) @method('PUT') @endif

                    <h2 class="h6 text-muted">Record</h2>
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Student no *</label>
                            <input type="text" class="form-control" name="student_no" value="{{ old('student_no', $student?->student_no) }}" required maxlength="40">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status *</label>
                            <select class="form-select" name="status" required>
                                @foreach (['applicant' => 'Applicant', 'active' => 'Active', 'suspended' => 'Suspended', 'withdrawn' => 'Withdrawn', 'graduated' => 'Graduated', 'transferred' => 'Transferred'] as $v => $l)
                                    <option value="{{ $v }}" @selected(old('status', $student?->status ?? 'applicant') === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Admitted on</label>
                            <input type="date" class="form-control" name="admitted_on" value="{{ old('admitted_on', $student?->admitted_on?->toDateString()) }}">
                        </div>
                    </div>

                    <h2 class="h6 text-muted">Profile</h2>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Name (English) *</label>
                            <input type="text" class="form-control" name="name_en" value="{{ old('name_en', $p?->name_en) }}" required maxlength="191">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Name (Bangla)</label>
                            <input type="text" class="form-control" name="name_bn" value="{{ old('name_bn', $p?->name_bn) }}" maxlength="191">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Father's name</label>
                            <input type="text" class="form-control" name="father_name" value="{{ old('father_name', $p?->father_name) }}" maxlength="191">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Mother's name</label>
                            <input type="text" class="form-control" name="mother_name" value="{{ old('mother_name', $p?->mother_name) }}" maxlength="191">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Date of birth</label>
                            <input type="date" class="form-control" name="dob" value="{{ old('dob', $p?->dob?->toDateString()) }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Gender</label>
                            <select class="form-select" name="gender">
                                <option value="">—</option>
                                @foreach (['male' => 'Male', 'female' => 'Female', 'other' => 'Other'] as $v => $l)
                                    <option value="{{ $v }}" @selected(old('gender', $p?->gender) === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Blood group</label>
                            <select class="form-select" name="blood_group">
                                <option value="">—</option>
                                @foreach (['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $v)
                                    <option value="{{ $v }}" @selected(old('blood_group', $p?->blood_group) === $v)>{{ $v }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Nationality</label>
                            <input type="text" class="form-control" name="nationality" value="{{ old('nationality', $p?->nationality ?? 'Bangladeshi') }}" maxlength="60">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Birth reg. no</label>
                            <input type="text" class="form-control" name="birth_reg_no" value="{{ old('birth_reg_no', $p?->birth_reg_no) }}" maxlength="60">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">NID no</label>
                            <input type="text" class="form-control" name="nid_no" value="{{ old('nid_no', $p?->nid_no) }}" maxlength="30">
                        </div>
                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">
                            {{ $student ? 'Save changes' : 'Create student' }}
                        </button>
                        <a href="{{ $student ? route('admin.students.show', $student) : route('admin.students.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
