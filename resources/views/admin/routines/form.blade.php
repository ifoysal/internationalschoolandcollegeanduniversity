@extends('layouts.app')

@section('title', ($routine ? 'Edit' : 'New').' class routine — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h1 class="h5 mb-4">{{ $routine ? 'Edit class routine' : 'New class routine' }}</h1>

                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ $routine ? route('admin.routines.update', $routine) : route('admin.routines.store') }}">
                    @csrf
                    @if ($routine) @method('PUT') @endif

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Campus *</label>
                            <select class="form-select" name="campus_id" id="campus_id" required>
                                @foreach ($campuses as $campus)
                                    <option value="{{ $campus->id }}" @selected(old('campus_id', $routine?->campus_id) === $campus->id)>{{ $campus->code }} — {{ $campus->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Academic year *</label>
                            <select class="form-select" name="academic_year_id" id="academic_year_id" required>
                                @foreach ($academicYears as $y)
                                    <option value="{{ $y->id }}" @selected(old('academic_year_id', $routine?->academic_year_id) === $y->id)>{{ $y->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">Section *</label>
                            <select class="form-select" name="section_id" id="section_id" required>
                                <option value="">— Select —</option>
                                @foreach ($sections as $s)
                                    <option value="{{ $s->id }}" data-campus="{{ $s->class?->campus_id }}" data-year="{{ $s->academic_year_id }}" @selected(old('section_id', $routine?->section_id) === $s->id)>{{ $s->class?->name_en }} — {{ $s->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Routine name *</label>
                            <input type="text" class="form-control" name="name" value="{{ old('name', $routine?->name) }}" required maxlength="191" placeholder="e.g. Morning routine">
                        </div>
                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">
                            {{ $routine ? 'Save changes' : 'Create routine' }}
                        </button>
                        <a href="{{ route('admin.routines.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
const campusSel = document.getElementById('campus_id');
const yearSel = document.getElementById('academic_year_id');
const secSel = document.getElementById('section_id');
function filterSections() {
    const cid = campusSel.value, yid = yearSel.value;
    [...secSel.options].forEach(o => {
        if (!o.value) return;
        o.hidden = o.dataset.campus !== cid || o.dataset.year !== yid;
        if (o.hidden && o.selected) { o.selected = false; secSel.value = ''; }
    });
}
campusSel.addEventListener('change', filterSections);
yearSel.addEventListener('change', filterSections);
filterSections();
</script>
@endsection
