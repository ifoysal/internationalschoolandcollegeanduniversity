@extends('layouts.app')

@section('title', 'New attendance session — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h1 class="h5 mb-4">New attendance session</h1>

                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ route('admin.attendance.store') }}">
                    @csrf

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Campus *</label>
                            <select class="form-select" name="campus_id" id="campus_id" required>
                                @foreach ($campuses as $campus)
                                    <option value="{{ $campus->id }}" @selected(old('campus_id') === $campus->id)>{{ $campus->code }} — {{ $campus->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Section *</label>
                            <select class="form-select" name="section_id" id="section_id" required>
                                <option value="">— Select —</option>
                                @foreach ($sections as $s)
                                    <option value="{{ $s->id }}" data-campus="{{ $s->class?->campus_id }}" @selected(old('section_id') === $s->id)>{{ $s->class?->name_en }} — {{ $s->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Subject</label>
                            <select class="form-select" name="subject_id">
                                <option value="">— General / homeroom —</option>
                                @foreach ($subjects as $s)
                                    <option value="{{ $s->id }}" @selected(old('subject_id') === $s->id)>{{ $s->code }} — {{ $s->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Teacher</label>
                            <select class="form-select" name="employee_id" id="employee_id">
                                <option value="">— None —</option>
                                @foreach ($employees as $e)
                                    <option value="{{ $e->id }}" data-campus="{{ $e->campus_id }}" @selected(old('employee_id') === $e->id)>{{ $e->employee_no }} — {{ $e->user?->profile?->full_name_en ?? 'No linked user' }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Session date *</label>
                            <input type="date" class="form-control" name="session_date" value="{{ old('session_date', now()->toDateString()) }}" required>
                        </div>
                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Create session</button>
                        <a href="{{ route('admin.attendance.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
const campusSel = document.getElementById('campus_id');
function filterCampus(sel) {
    const cid = campusSel.value;
    [...sel.options].forEach(o => {
        if (!o.value || !o.dataset.campus) return;
        o.hidden = o.dataset.campus !== cid;
        if (o.hidden && o.selected) { o.selected = false; sel.value = ''; }
    });
}
campusSel.addEventListener('change', () => { filterCampus(document.getElementById('section_id')); filterCampus(document.getElementById('employee_id')); });
filterCampus(document.getElementById('section_id'));
filterCampus(document.getElementById('employee_id'));
</script>
@endsection
