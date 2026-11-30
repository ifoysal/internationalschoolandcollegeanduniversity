@extends('layouts.app')

@section('title', ($membership ? 'Edit' : 'New').' membership — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h1 class="h5 mb-4">{{ $membership ? 'Edit membership' : 'New membership' }}</h1>

                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ $membership ? route('admin.library-members.update', $membership) : route('admin.library-members.store') }}">
                    @csrf
                    @if ($membership) @method('PUT') @endif

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Member type *</label>
                            <select class="form-select" name="member_type" id="member_type" required>
                                @foreach (['student' => 'Student', 'staff' => 'Staff'] as $v => $l)
                                    <option value="{{ $v }}" @selected(old('member_type', $membership?->member_type ?? 'student') === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Branch *</label>
                            <select class="form-select" name="library_branch_id" required>
                                @foreach ($branches as $branch)
                                    <option value="{{ $branch->id }}" @selected(old('library_branch_id', $membership?->library_branch_id) === $branch->id)>{{ $branch->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Membership no. *</label>
                            <input type="text" class="form-control" name="membership_no" value="{{ old('membership_no', $membership?->membership_no) }}" required maxlength="40">
                        </div>
                        <div class="col-md-6" id="student_field">
                            <label class="form-label">Student *</label>
                            <select class="form-select" name="student_id">
                                <option value="">— Select student —</option>
                                @foreach ($students as $student)
                                    <option value="{{ $student->id }}" @selected(old('student_id', $membership?->student_id) === $student->id)>
                                        {{ $student->student_no }} — {{ $student->user?->profile?->full_name_en ?? $student->user?->email ?? '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 d-none" id="user_field">
                            <label class="form-label">Staff user *</label>
                            <select class="form-select" name="user_id">
                                <option value="">— Select user —</option>
                                @foreach ($users as $user)
                                    <option value="{{ $user->id }}" @selected(old('user_id', $membership?->user_id) === $user->id)>
                                        {{ $user->profile?->full_name_en ?? $user->email }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status *</label>
                            <select class="form-select" name="status" required>
                                @foreach (['active' => 'Active', 'suspended' => 'Suspended', 'expired' => 'Expired'] as $v => $l)
                                    <option value="{{ $v }}" @selected(old('status', $membership?->status ?? 'active') === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Issued on</label>
                            <input type="date" class="form-control" name="issued_on" value="{{ old('issued_on', $membership?->issued_on?->format('Y-m-d')) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Expires on</label>
                            <input type="date" class="form-control" name="expires_on" value="{{ old('expires_on', $membership?->expires_on?->format('Y-m-d')) }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Notes</label>
                            <textarea class="form-control" name="notes" rows="2">{{ old('notes', $membership?->notes) }}</textarea>
                        </div>
                    </div>

                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">{{ $membership ? 'Save changes' : 'Create membership' }}</button>
                        <a href="{{ route('admin.library-members.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const type = document.getElementById('member_type');
    const studentField = document.getElementById('student_field');
    const userField = document.getElementById('user_field');
    function sync() {
        const isStudent = type.value === 'student';
        studentField.classList.toggle('d-none', !isStudent);
        userField.classList.toggle('d-none', isStudent);
        studentField.querySelector('select').required = isStudent;
        userField.querySelector('select').required = !isStudent;
    }
    type.addEventListener('change', sync);
    sync();
})();
</script>
@endsection
