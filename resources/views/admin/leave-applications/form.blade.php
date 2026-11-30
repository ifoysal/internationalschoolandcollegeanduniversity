@extends('layouts.app')

@section('title', 'New leave application — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h1 class="h5 mb-4">New leave application</h1>

                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ route('admin.leave-applications.store') }}">
                    @csrf

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Applicant user *</label>
                            <select class="form-select" name="applicant_user_id" required>
                                <option value="">— Select —</option>
                                @foreach ($users as $u)
                                    <option value="{{ $u->id }}" @selected(old('applicant_user_id') === $u->id)>{{ $u->profile?->full_name_en ?? $u->email ?? $u->phone }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Employee</label>
                            <select class="form-select" name="employee_id" id="employee_id">
                                <option value="">— None —</option>
                                @foreach ($employees as $e)
                                    <option value="{{ $e->id }}" data-user="{{ $e->user_id }}" @selected(old('employee_id') === $e->id)>{{ $e->employee_no }} — {{ $e->user?->profile?->full_name_en ?? 'No linked user' }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Leave type *</label>
                            <select class="form-select" name="leave_type_id" required>
                                @foreach ($leaveTypes as $t)
                                    <option value="{{ $t->id }}" @selected(old('leave_type_id') === $t->id)>{{ $t->code }} — {{ $t->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">From *</label>
                            <input type="date" class="form-control" name="from_date" value="{{ old('from_date') }}" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">To *</label>
                            <input type="date" class="form-control" name="to_date" value="{{ old('to_date') }}" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Reason</label>
                            <textarea class="form-control" name="reason" rows="3">{{ old('reason') }}</textarea>
                        </div>
                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Submit application</button>
                        <a href="{{ route('admin.leave-applications.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Auto-fill applicant from the selected employee's linked user.
const empSel = document.getElementById('employee_id');
const userSel = document.querySelector('select[name="applicant_user_id"]');
empSel.addEventListener('change', () => {
    const opt = empSel.selectedOptions[0];
    if (opt && opt.dataset.user) userSel.value = opt.dataset.user;
});
</script>
@endsection
