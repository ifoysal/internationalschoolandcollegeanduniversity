@extends('layouts.app')

@section('title', ($year ? 'Edit' : 'New').' academic year — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h1 class="h5 mb-4">{{ $year ? 'Edit academic year' : 'New academic year' }}</h1>

                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif

                @php $terms = old('terms', $year?->terms?->map(fn ($t) => $t->only(['id', 'name', 'kind', 'starts_on', 'ends_on', 'sequence']))->all() ?? []); @endphp

                <form method="POST" action="{{ $year ? route('admin.academic-years.update', $year) : route('admin.academic-years.store') }}">
                    @csrf
                    @if ($year) @method('PUT') @endif

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Name *</label>
                            <input type="text" class="form-control" name="name" value="{{ old('name', $year?->name) }}" required maxlength="100" placeholder="2026">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Starts *</label>
                            <input type="date" class="form-control" name="starts_on" value="{{ old('starts_on', $year?->starts_on?->toDateString()) }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Ends *</label>
                            <input type="date" class="form-control" name="ends_on" value="{{ old('ends_on', $year?->ends_on?->toDateString()) }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status *</label>
                            <select class="form-select" name="status" required>
                                @foreach (['planned' => 'Planned', 'open' => 'Open', 'closed' => 'Closed', 'archived' => 'Archived'] as $v => $l)
                                    <option value="{{ $v }}" @selected(old('status', $year?->status ?? 'planned') === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <h2 class="h6 mt-4 mb-2">Terms / semesters</h2>
                    <div id="terms"></div>
                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="addTerm()">Add term</button>

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">
                            {{ $year ? 'Save changes' : 'Create year' }}
                        </button>
                        <a href="{{ route('admin.academic-years.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<template id="term-template">
    <div class="row g-2 align-items-end mb-2 term-row">
        <input type="hidden" name="terms[IDX][id]">
        <div class="col-md-3"><input type="text" class="form-control" name="terms[IDX][name]" placeholder="Term name *" required></div>
        <div class="col-md-2">
            <select class="form-select" name="terms[IDX][kind]">
                <option value="term">Term</option><option value="semester">Semester</option><option value="trimester">Trimester</option>
            </select>
        </div>
        <div class="col-md-2"><input type="date" class="form-control" name="terms[IDX][starts_on]"></div>
        <div class="col-md-2"><input type="date" class="form-control" name="terms[IDX][ends_on]"></div>
        <div class="col-md-1"><input type="number" class="form-control" name="terms[IDX][sequence]" placeholder="#" min="1" max="99"></div>
        <div class="col-md-2"><button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('.term-row').remove()">Remove</button></div>
    </div>
</template>

<script>
const existingTerms = @json($terms);
let termIdx = 0;

function addTerm(t) {
    const tpl = document.getElementById('term-template');
    const html = tpl.innerHTML.replaceAll('IDX', termIdx++);
    const div = document.createElement('div');
    div.innerHTML = html;
    const row = div.firstElementChild;
    if (t) {
        row.querySelector('[name$="[id]"]').value = t.id || '';
        row.querySelector('[name$="[name]"]').value = t.name || '';
        row.querySelector('[name$="[kind]"]').value = t.kind || 'term';
        row.querySelector('[name$="[starts_on]"]').value = (t.starts_on || '').slice(0, 10);
        row.querySelector('[name$="[ends_on]"]').value = (t.ends_on || '').slice(0, 10);
        row.querySelector('[name$="[sequence]"]').value = t.sequence || '';
    }
    document.getElementById('terms').appendChild(row);
}

existingTerms.forEach(addTerm);
</script>
@endsection
