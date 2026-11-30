@extends('layouts.app')

@section('title', 'Edit '.$version->version.' — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h1 class="h5 mb-1">{{ $scale->name }} — version {{ $version->version }}</h1>
                <p class="text-muted small">Define percentage ranges. Rules are matched top-down; keep ranges contiguous and non-overlapping.</p>

                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif

                @php $rules = old('rules', $version->rules->map(fn ($r) => $r->only(['id', 'min_percent', 'max_percent', 'letter', 'grade_point', 'remark']))->all()); @endphp

                <form method="POST" action="{{ route('admin.grading-scales.versions.update', [$scale, $version]) }}">
                    @csrf @method('PUT')

                    <div class="row g-2 mb-2">
                        <div class="col-md-3"><label class="form-label">Version *</label>
                            <input type="text" class="form-control" name="version" value="{{ old('version', $version->version) }}" required maxlength="40"></div>
                        <div class="col-md-3"><label class="form-label">Effective from</label>
                            <input type="date" class="form-control" name="effective_from" value="{{ old('effective_from', $version->effective_from?->toDateString()) }}"></div>
                        <div class="col-md-3"><label class="form-label">Effective to</label>
                            <input type="date" class="form-control" name="effective_to" value="{{ old('effective_to', $version->effective_to?->toDateString()) }}"></div>
                        <div class="col-md-3"></div>
                    </div>

                    <h2 class="h6 mt-4 mb-2">Grade rules</h2>
                    <div id="rules"></div>
                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="addRule()">Add rule</button>

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Save version</button>
                        <a href="{{ route('admin.grading-scales.show', $scale) }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<template id="rule-template">
    <div class="row g-2 align-items-end mb-2 rule-row">
        <input type="hidden" name="rules[IDX][id]">
        <div class="col-md-2"><label class="form-label small">Min %</label><input type="number" step="0.01" class="form-control" name="rules[IDX][min_percent]" required></div>
        <div class="col-md-2"><label class="form-label small">Max %</label><input type="number" step="0.01" class="form-control" name="rules[IDX][max_percent]" required></div>
        <div class="col-md-2"><label class="form-label small">Letter</label><input type="text" class="form-control" name="rules[IDX][letter]" maxlength="5" required></div>
        <div class="col-md-2"><label class="form-label small">Grade point</label><input type="number" step="0.01" class="form-control" name="rules[IDX][grade_point]"></div>
        <div class="col-md-3"><label class="form-label small">Remark</label><input type="text" class="form-control" name="rules[IDX][remark]" maxlength="191"></div>
        <div class="col-md-1"><button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('.rule-row').remove()">×</button></div>
    </div>
</template>

<script>
const existingRules = @json($rules);
let ruleIdx = 0;
function addRule(r) {
    const html = document.getElementById('rule-template').innerHTML.replaceAll('IDX', ruleIdx++);
    const div = document.createElement('div');
    div.innerHTML = html;
    const row = div.firstElementChild;
    if (r) {
        row.querySelector('[name$="[id]"]').value = r.id || '';
        row.querySelector('[name$="[min_percent]"]').value = r.min_percent ?? '';
        row.querySelector('[name$="[max_percent]"]').value = r.max_percent ?? '';
        row.querySelector('[name$="[letter]"]').value = r.letter || '';
        row.querySelector('[name$="[grade_point]"]').value = r.grade_point ?? '';
        row.querySelector('[name$="[remark]"]').value = r.remark || '';
    }
    document.getElementById('rules').appendChild(row);
}
existingRules.forEach(addRule);
</script>
@endsection
