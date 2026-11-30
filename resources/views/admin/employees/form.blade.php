@extends('layouts.app')

@section('title', ($employee ? 'Edit' : 'New').' employee — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h1 class="h5 mb-4">{{ $employee ? 'Edit employee' : 'New employee' }}</h1>

                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ $employee ? route('admin.employees.update', $employee) : route('admin.employees.store') }}">
                    @csrf
                    @if ($employee) @method('PUT') @endif

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Campus *</label>
                            <select class="form-select" name="campus_id" id="campus_id" required>
                                @foreach ($campuses as $campus)
                                    <option value="{{ $campus->id }}" @selected(old('campus_id', $employee?->campus_id) === $campus->id)>{{ $campus->code }} — {{ $campus->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Employee no. *</label>
                            <input type="text" class="form-control" name="employee_no" value="{{ old('employee_no', $employee?->employee_no) }}" required maxlength="40">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Joined on</label>
                            <input type="date" class="form-control" name="joined_on" value="{{ old('joined_on', $employee?->joined_on?->toDateString()) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Linked user account</label>
                            <select class="form-select" name="user_id">
                                <option value="">— None —</option>
                                @foreach ($users as $u)
                                    <option value="{{ $u->id }}" @selected(old('user_id', $employee?->user_id) === $u->id)>
                                        {{ $u->profile?->full_name_en ?? $u->email ?? $u->phone }} ({{ $u->email ?? $u->phone }})
                                    </option>
                                @endforeach
                            </select>
                            <div class="form-text">Optional — links this employee record to a portal login.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Department</label>
                            <select class="form-select" name="department_id" id="department_id">
                                <option value="">— None —</option>
                                @foreach ($departments as $dept)
                                    <option value="{{ $dept->id }}" data-campus="{{ $dept->campus_id }}" @selected(old('department_id', $employee?->department_id) === $dept->id)>{{ $dept->code }} — {{ $dept->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Designation</label>
                            <select class="form-select" name="designation_id">
                                <option value="">— None —</option>
                                @foreach ($designations as $d)
                                    <option value="{{ $d->id }}" @selected(old('designation_id', $employee?->designation_id) === $d->id)>{{ $d->code }} — {{ $d->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status *</label>
                            <select class="form-select" name="status" required>
                                @foreach (['active', 'inactive', 'resigned', 'terminated'] as $s)
                                    <option value="{{ $s }}" @selected(old('status', $employee?->status ?? 'active') === $s)>{{ ucfirst($s) }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">
                            {{ $employee ? 'Save changes' : 'Create employee' }}
                        </button>
                        <a href="{{ route('admin.employees.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
const campusSelect = document.getElementById('campus_id');
const deptSelect = document.getElementById('department_id');
function filterDepts() {
    const cid = campusSelect.value;
    [...deptSelect.options].forEach(o => {
        if (!o.value) return;
        o.hidden = o.dataset.campus !== cid;
        if (o.hidden && o.selected) { o.selected = false; deptSelect.value = ''; }
    });
}
campusSelect.addEventListener('change', filterDepts);
filterDepts();
</script>
@endsection
