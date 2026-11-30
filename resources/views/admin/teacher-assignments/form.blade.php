@extends('layouts.app')

@section('title', ($assignment ? 'Edit' : 'New').' teacher assignment — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h1 class="h5 mb-4">{{ $assignment ? 'Edit teacher assignment' : 'New teacher assignment' }}</h1>

                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ $assignment ? route('admin.teacher-assignments.update', $assignment) : route('admin.teacher-assignments.store') }}">
                    @csrf
                    @if ($assignment) @method('PUT') @endif

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Campus *</label>
                            <select class="form-select" name="campus_id" id="campus_id" required>
                                @foreach ($campuses as $campus)
                                    <option value="{{ $campus->id }}" @selected(old('campus_id', $assignment?->campus_id) === $campus->id)>{{ $campus->code }} — {{ $campus->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Academic year *</label>
                            <select class="form-select" name="academic_year_id" required>
                                @foreach ($academicYears as $y)
                                    <option value="{{ $y->id }}" @selected(old('academic_year_id', $assignment?->academic_year_id) === $y->id)>{{ $y->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Teacher (employee) *</label>
                            <select class="form-select" name="employee_id" id="employee_id" required>
                                <option value="">— Select —</option>
                                @foreach ($employees as $e)
                                    <option value="{{ $e->id }}" data-campus="{{ $e->campus_id }}" @selected(old('employee_id', $assignment?->employee_id) === $e->id)>
                                        {{ $e->employee_no }} — {{ $e->user?->profile?->full_name_en ?? 'No linked user' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Class *</label>
                            <select class="form-select" name="class_id" id="class_id" required>
                                <option value="">— Select —</option>
                                @foreach ($classes as $c)
                                    <option value="{{ $c->id }}" data-campus="{{ $c->campus_id }}" @selected(old('class_id', $assignment?->class_id) === $c->id)>{{ $c->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Section</label>
                            <select class="form-select" name="section_id" id="section_id">
                                <option value="">— All sections —</option>
                                @foreach ($sections as $s)
                                    <option value="{{ $s->id }}" data-class="{{ $s->class_id }}" data-year="{{ $s->academic_year_id }}" @selected(old('section_id', $assignment?->section_id) === $s->id)>{{ $s->name }}</option>
                                @endforeach
                            </select>
                            <div class="form-text">Leave blank to apply to every section of the class.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Subject *</label>
                            <select class="form-select" name="subject_id" required>
                                @foreach ($subjects as $s)
                                    <option value="{{ $s->id }}" @selected(old('subject_id', $assignment?->subject_id) === $s->id)>{{ $s->code }} — {{ $s->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Role *</label>
                            <select class="form-select" name="role" required>
                                @foreach (['subject_teacher' => 'Subject teacher', 'class_teacher' => 'Class teacher', 'co_teacher' => 'Co-teacher', 'assistant' => 'Assistant'] as $v => $label)
                                    <option value="{{ $v }}" @selected(old('role', $assignment?->role ?? 'subject_teacher') === $v)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status *</label>
                            <select class="form-select" name="status" required>
                                <option value="active" @selected(old('status', $assignment?->status ?? 'active') === 'active')>Active</option>
                                <option value="inactive" @selected(old('status', $assignment?->status) === 'inactive')>Inactive</option>
                            </select>
                        </div>
                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">
                            {{ $assignment ? 'Save changes' : 'Create assignment' }}
                        </button>
                        <a href="{{ route('admin.teacher-assignments.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
const campusSel = document.getElementById('campus_id');
const yearSel = document.querySelector('select[name="academic_year_id"]');
const classSel = document.getElementById('class_id');
const empSel = document.getElementById('employee_id');
const secSel = document.getElementById('section_id');

function filterByCampus(sel) {
    const cid = campusSel.value;
    [...sel.options].forEach(o => {
        if (!o.value || !o.dataset.campus) return;
        o.hidden = o.dataset.campus !== cid;
        if (o.hidden && o.selected) { o.selected = false; sel.value = ''; }
    });
}
function filterSections() {
    const cid = classSel.value, yid = yearSel.value;
    [...secSel.options].forEach(o => {
        if (!o.value) return;
        o.hidden = o.dataset.class !== cid || o.dataset.year !== yid;
        if (o.hidden && o.selected) { o.selected = false; secSel.value = ''; }
    });
}
campusSel.addEventListener('change', () => { filterByCampus(empSel); filterByCampus(classSel); filterSections(); });
classSel.addEventListener('change', filterSections);
yearSel.addEventListener('change', filterSections);
filterByCampus(empSel); filterByCampus(classSel); filterSections();
</script>
@endsection
