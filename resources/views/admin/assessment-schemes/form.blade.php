@extends('layouts.app')

@section('title', ($scheme ? 'Edit' : 'New').' assessment scheme — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h1 class="h5 mb-4">{{ $scheme ? 'Edit assessment scheme' : 'New assessment scheme' }}</h1>

                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif

                @php $components = old('components', $scheme?->components?->map(fn ($c) => $c->only(['id', 'name', 'type', 'max_marks', 'pass_marks', 'weight']))->all() ?? []); @endphp

                <form method="POST" action="{{ $scheme ? route('admin.assessment-schemes.update', $scheme) : route('admin.assessment-schemes.store') }}">
                    @csrf
                    @if ($scheme) @method('PUT') @endif

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Curriculum version *</label>
                            <select class="form-select" name="curriculum_version_id" required>
                                @foreach ($versions as $version)
                                    <option value="{{ $version->id }}" @selected(old('curriculum_version_id', $scheme?->curriculum_version_id) === $version->id)>{{ $version->curriculum?->name_en }} {{ $version->version }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Name *</label>
                            <input type="text" class="form-control" name="name" value="{{ old('name', $scheme?->name) }}" required maxlength="191" placeholder="HSC 2026 pattern">
                        </div>
                    </div>

                    <h2 class="h6 mt-4 mb-2">Components</h2>
                    <div id="components"></div>
                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="addComponent()">Add component</button>

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">
                            {{ $scheme ? 'Save changes' : 'Create scheme' }}
                        </button>
                        <a href="{{ route('admin.assessment-schemes.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<template id="component-template">
    <div class="row g-2 align-items-end mb-2 component-row">
        <input type="hidden" name="components[IDX][id]">
        <div class="col-md-3"><label class="form-label small">Name *</label><input type="text" class="form-control" name="components[IDX][name]" required></div>
        <div class="col-md-2"><label class="form-label small">Type *</label>
            <select class="form-select" name="components[IDX][type]" required>
                @foreach (['exam' => 'Exam', 'quiz' => 'Quiz', 'assignment' => 'Assignment', 'attendance' => 'Attendance', 'presentation' => 'Presentation', 'other' => 'Other'] as $v => $l)
                    <option value="{{ $v }}">{{ $l }}</option>
                @endforeach
            </select></div>
        <div class="col-md-2"><label class="form-label small">Max marks *</label><input type="number" step="0.01" class="form-control" name="components[IDX][max_marks]" required></div>
        <div class="col-md-2"><label class="form-label small">Pass marks</label><input type="number" step="0.01" class="form-control" name="components[IDX][pass_marks]"></div>
        <div class="col-md-2"><label class="form-label small">Weight %</label><input type="number" step="0.01" class="form-control" name="components[IDX][weight]"></div>
        <div class="col-md-1"><button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('.component-row').remove()">×</button></div>
    </div>
</template>

<script>
const existingComponents = @json($components);
let compIdx = 0;
function addComponent(c) {
    const html = document.getElementById('component-template').innerHTML.replaceAll('IDX', compIdx++);
    const div = document.createElement('div');
    div.innerHTML = html;
    const row = div.firstElementChild;
    if (c) {
        row.querySelector('[name$="[id]"]').value = c.id || '';
        row.querySelector('[name$="[name]"]').value = c.name || '';
        row.querySelector('[name$="[type]"]').value = c.type || 'exam';
        row.querySelector('[name$="[max_marks]"]').value = c.max_marks ?? '';
        row.querySelector('[name$="[pass_marks]"]').value = c.pass_marks ?? '';
        row.querySelector('[name$="[weight]"]').value = c.weight ?? '';
    }
    document.getElementById('components').appendChild(row);
}
existingComponents.forEach(addComponent);
</script>
@endsection
