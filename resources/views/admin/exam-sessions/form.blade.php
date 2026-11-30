@extends('layouts.app')

@section('title', ($session ? 'Edit' : 'New').' examination session — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h1 class="h5 mb-4">{{ $session ? 'Edit examination session' : 'New examination session' }}</h1>

                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ $session ? route('admin.exam-sessions.update', $session) : route('admin.exam-sessions.store') }}">
                    @csrf
                    @if ($session) @method('PUT') @endif

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Campus *</label>
                            <select class="form-select" name="campus_id" required>
                                @foreach ($campuses as $campus)
                                    <option value="{{ $campus->id }}" @selected(old('campus_id', $session?->campus_id) === $campus->id)>{{ $campus->code }} — {{ $campus->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Name *</label>
                            <input type="text" class="form-control" name="name" value="{{ old('name', $session?->name) }}" required maxlength="191" placeholder="e.g. Fall 2026 Final Exams">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Academic year *</label>
                            <select class="form-select" name="academic_year_id" id="academic_year_id" required>
                                @foreach ($academicYears as $y)
                                    <option value="{{ $y->id }}" data-year="{{ $y->id }}" @selected(old('academic_year_id', $session?->academic_year_id) === $y->id)>{{ $y->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Term *</label>
                            <select class="form-select" name="term_id" id="term_id" required>
                                <option value="">— Select term —</option>
                                @foreach ($terms as $t)
                                    <option value="{{ $t->id }}" data-year="{{ $t->academic_year_id }}" @selected(old('term_id', $session?->term_id) === $t->id)>{{ $t->name }} ({{ $t->kind }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status *</label>
                            <select class="form-select" name="status" required>
                                @foreach (['draft' => 'Draft', 'open' => 'Open', 'closed' => 'Closed'] as $v => $label)
                                    <option value="{{ $v }}" @selected(old('status', $session?->status ?? 'draft') === $v)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">
                            {{ $session ? 'Save changes' : 'Create session' }}
                        </button>
                        <a href="{{ route('admin.exam-sessions.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
const yearSel = document.getElementById('academic_year_id');
const termSel = document.getElementById('term_id');
function filterTerms() {
    const yid = yearSel.value;
    [...termSel.options].forEach(o => {
        if (!o.value) return;
        o.hidden = o.dataset.year !== yid;
        if (o.hidden && o.selected) { o.selected = false; termSel.value = ''; }
    });
}
yearSel.addEventListener('change', filterTerms);
filterTerms();
</script>
@endsection
