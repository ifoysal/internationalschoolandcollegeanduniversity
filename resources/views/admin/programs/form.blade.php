@extends('layouts.app')

@section('title', ($program ? 'Edit' : 'New').' program — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h1 class="h5 mb-4">{{ $program ? 'Edit program' : 'New program' }}</h1>

                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ $program ? route('admin.programs.update', $program) : route('admin.programs.store') }}">
                    @csrf
                    @if ($program) @method('PUT') @endif

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Campus *</label>
                            <select class="form-select" name="campus_id" id="campus_id" required>
                                @foreach ($campuses as $campus)
                                    <option value="{{ $campus->id }}" @selected(old('campus_id', $program?->campus_id) === $campus->id)>{{ $campus->code }} — {{ $campus->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Department</label>
                            <select class="form-select" name="department_id" id="department_id">
                                <option value="">— None —</option>
                                @foreach ($departments as $dept)
                                    <option value="{{ $dept->id }}" data-campus="{{ $dept->campus_id }}" @selected(old('department_id', $program?->department_id) === $dept->id)>{{ $dept->code }} — {{ $dept->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Education level *</label>
                            <select class="form-select" name="education_level_id" required>
                                @foreach ($levels as $level)
                                    <option value="{{ $level->id }}" @selected(old('education_level_id', $program?->education_level_id) === $level->id)>{{ $level->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Curriculum version</label>
                            <select class="form-select" name="curriculum_version_id">
                                <option value="">— None —</option>
                                @foreach ($versions as $version)
                                    <option value="{{ $version->id }}" @selected(old('curriculum_version_id', $program?->curriculum_version_id) === $version->id)>{{ $version->curriculum?->name_en }} {{ $version->version }} ({{ $version->status }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Code *</label>
                            <input type="text" class="form-control" name="code" value="{{ old('code', $program?->code) }}" required maxlength="40">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status *</label>
                            <select class="form-select" name="status" required>
                                @foreach (['active' => 'Active', 'inactive' => 'Inactive', 'suspended' => 'Suspended'] as $v => $l)
                                    <option value="{{ $v }}" @selected(old('status', $program?->status ?? 'active') === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Name (English) *</label>
                            <input type="text" class="form-control" name="name_en" value="{{ old('name_en', $program?->name_en) }}" required maxlength="191">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Name (Bangla)</label>
                            <input type="text" class="form-control" name="name_bn" value="{{ old('name_bn', $program?->name_bn) }}" maxlength="191">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Duration (terms)</label>
                            <input type="number" class="form-control" name="duration_terms" value="{{ old('duration_terms', $program?->duration_terms) }}" min="1" max="20">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Total credits</label>
                            <input type="number" class="form-control" name="total_credits" value="{{ old('total_credits', $program?->total_credits) }}" min="0" max="500">
                        </div>
                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">
                            {{ $program ? 'Save changes' : 'Create program' }}
                        </button>
                        <a href="{{ route('admin.programs.index') }}" class="btn btn-outline-secondary">Cancel</a>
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
