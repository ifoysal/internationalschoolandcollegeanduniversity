@extends('layouts.app')

@section('title', ($class ? 'Edit' : 'New').' class — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h1 class="h5 mb-4">{{ $class ? 'Edit class' : 'New class' }}</h1>

                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ $class ? route('admin.classes.update', $class) : route('admin.classes.store') }}">
                    @csrf
                    @if ($class) @method('PUT') @endif

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Campus *</label>
                            <select class="form-select" name="campus_id" id="campus_id" required>
                                @foreach ($campuses as $campus)
                                    <option value="{{ $campus->id }}" @selected(old('campus_id', $class?->campus_id) === $campus->id)>{{ $campus->code }} — {{ $campus->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Program *</label>
                            <select class="form-select" name="program_id" id="program_id" required>
                                @foreach ($programs as $program)
                                    <option value="{{ $program->id }}" data-campus="{{ $program->campus_id }}" @selected(old('program_id', $class?->program_id) === $program->id)>{{ $program->code }} — {{ $program->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Education level *</label>
                            <select class="form-select" name="education_level_id" required>
                                @foreach ($levels as $level)
                                    <option value="{{ $level->id }}" @selected(old('education_level_id', $class?->education_level_id) === $level->id)>{{ $level->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Sequence *</label>
                            <input type="number" class="form-control" name="sequence" value="{{ old('sequence', $class?->sequence ?? 1) }}" required min="1" max="99">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Name (English) *</label>
                            <input type="text" class="form-control" name="name_en" value="{{ old('name_en', $class?->name_en) }}" required maxlength="191">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Name (Bangla)</label>
                            <input type="text" class="form-control" name="name_bn" value="{{ old('name_bn', $class?->name_bn) }}" maxlength="191">
                        </div>
                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">
                            {{ $class ? 'Save changes' : 'Create class' }}
                        </button>
                        <a href="{{ route('admin.classes.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
const campusSelect = document.getElementById('campus_id');
const programSelect = document.getElementById('program_id');
function filterPrograms() {
    const cid = campusSelect.value;
    [...programSelect.options].forEach(o => {
        if (!o.value) return;
        o.hidden = o.dataset.campus !== cid;
        if (o.hidden && o.selected) { o.selected = false; programSelect.value = ''; }
    });
}
campusSelect.addEventListener('change', filterPrograms);
filterPrograms();
</script>
@endsection
