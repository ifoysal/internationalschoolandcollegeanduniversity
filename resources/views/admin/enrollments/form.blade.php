@extends('layouts.app')

@section('title', ($enrollment ? 'Edit' : 'New').' enrollment — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h1 class="h5 mb-4">{{ $enrollment ? 'Edit enrollment' : 'New enrollment' }}</h1>

                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ $enrollment ? route('admin.enrollments.update', $enrollment) : route('admin.enrollments.store') }}">
                    @csrf
                    @if ($enrollment) @method('PUT') @endif

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Student *</label>
                            <select class="form-select" name="student_id" required>
                                <option value="">— Select —</option>
                                @foreach ($students as $student)
                                    <option value="{{ $student->id }}" @selected(old('student_id', $enrollment?->student_id) === $student->id)>{{ $student->student_no }} — {{ $student->profile?->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Academic year *</label>
                            <select class="form-select" name="academic_year_id" required>
                                @foreach ($years as $year)
                                    <option value="{{ $year->id }}" @selected(old('academic_year_id', $enrollment?->academic_year_id) === $year->id)>{{ $year->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Campus *</label>
                            <select class="form-select" name="campus_id" id="campus_id" required>
                                @foreach ($campuses as $campus)
                                    <option value="{{ $campus->id }}" @selected(old('campus_id', $enrollment?->campus_id) === $campus->id)>{{ $campus->code }} — {{ $campus->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Program *</label>
                            <select class="form-select" name="program_id" id="program_id" required>
                                @foreach ($programs as $program)
                                    <option value="{{ $program->id }}" data-campus="{{ $program->campus_id }}" @selected(old('program_id', $enrollment?->program_id) === $program->id)>{{ $program->code }} — {{ $program->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Class *</label>
                            <select class="form-select" name="class_id" id="class_id" required>
                                @foreach ($classes as $class)
                                    <option value="{{ $class->id }}" data-campus="{{ $class->campus_id }}" @selected(old('class_id', $enrollment?->class_id) === $class->id)>{{ $class->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Section</label>
                            <select class="form-select" name="section_id" id="section_id">
                                <option value="">— None —</option>
                                @foreach ($sections as $section)
                                    <option value="{{ $section->id }}" data-class="{{ $section->class_id }}" data-year="{{ $section->academic_year_id }}" @selected(old('section_id', $enrollment?->section_id) === $section->id)>{{ $section->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Roll no</label>
                            <input type="text" class="form-control" name="roll_no" value="{{ old('roll_no', $enrollment?->roll_no) }}" maxlength="40">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status *</label>
                            <select class="form-select" name="status" required>
                                @foreach (['active' => 'Active', 'promoted' => 'Promoted', 'retained' => 'Retained', 'transferred' => 'Transferred', 'withdrawn' => 'Withdrawn', 'graduated' => 'Graduated'] as $v => $l)
                                    <option value="{{ $v }}" @selected(old('status', $enrollment?->status ?? 'active') === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Started on *</label>
                            <input type="date" class="form-control" name="started_on" value="{{ old('started_on', $enrollment?->started_on?->toDateString() ?? now()->toDateString()) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Ended on</label>
                            <input type="date" class="form-control" name="ended_on" value="{{ old('ended_on', $enrollment?->ended_on?->toDateString()) }}">
                        </div>
                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">
                            {{ $enrollment ? 'Save changes' : 'Create enrollment' }}
                        </button>
                        <a href="{{ route('admin.enrollments.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>

        @if($enrollment && $curriculumSubjects->isNotEmpty())
        <div class="card erp-card mt-4">
            <div class="card-body">
                <h2 class="h6 mb-1">Curriculum subjects</h2>
                <p class="text-muted small">Tick subjects to assign to this enrollment; check "opt" for optional subjects.</p>
                <form method="POST" action="{{ route('admin.enrollments.subjects.sync', $enrollment) }}">
                    @csrf
                    <div class="row">
                        @foreach($curriculumSubjects as $cs)
                            @php $sid = $cs->subject_id; @endphp
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="subjects[]" value="{{ $sid }}" id="sub_{{ $sid }}"
                                        @checked(isset($assignedSubjectIds[$sid]))>
                                    <label class="form-check-label" for="sub_{{ $sid }}">
                                        {{ $cs->subject?->code }} — {{ $cs->subject?->name_en }}
                                        @if($cs->is_compulsory)<span class="badge bg-light text-dark border">compulsory</span>@endif
                                    </label>
                                    <input class="form-check-input ms-2" type="checkbox" name="optional[]" value="{{ $sid }}" id="opt_{{ $sid }}"
                                        @checked(!empty($assignedSubjectIds[$sid])) title="Optional">
                                    <label class="form-check-label small text-muted" for="opt_{{ $sid }}">opt</label>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <button class="btn btn-sm btn-primary mt-3" style="background:var(--erp-teal);border-color:var(--erp-teal)">Save subjects</button>
                </form>
            </div>
        </div>
        @elseif($enrollment)
        <div class="alert alert-info mt-4 mb-0">No curriculum subjects found — link a curriculum version to the program first.</div>
        @endif
    </div>
</div>

<script>
const campusSel = document.getElementById('campus_id');
const programSel = document.getElementById('program_id');
const classSel = document.getElementById('class_id');
const sectionSel = document.getElementById('section_id');
const yearSel = document.querySelector('[name="academic_year_id"]');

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
    [...sectionSel.options].forEach(o => {
        if (!o.value || !o.dataset.class) return;
        o.hidden = o.dataset.class !== cid || o.dataset.year !== yid;
        if (o.hidden && o.selected) { o.selected = false; sectionSel.value = ''; }
    });
}
campusSel.addEventListener('change', () => { filterByCampus(programSel); filterByCampus(classSel); filterSections(); });
classSel.addEventListener('change', filterSections);
yearSel.addEventListener('change', filterSections);
filterByCampus(programSel); filterByCampus(classSel); filterSections();
</script>
@endsection
