@extends('layouts.app')

@section('title', 'Grading scale '.$scale->name.' — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">{{ $scale->name }}</h1>
    <a href="{{ route('admin.grading-scales.index') }}" class="btn btn-outline-secondary btn-sm">Back</a>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card erp-card">
            <div class="card-body">
                <h2 class="h6 mb-3">Versions</h2>
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Version</th><th>Effective</th><th>Rules</th><th></th></tr></thead>
                    <tbody>
                        @forelse ($scale->versions as $version)
                            <tr>
                                <td>{{ $version->version }}</td>
                                <td>{{ $version->effective_from?->toDateString() ?? '—' }} → {{ $version->effective_to?->toDateString() ?? '—' }}</td>
                                <td>{{ $version->rules_count }}</td>
                                <td class="text-end">
                                    @if(auth()->user()->hasPermission('curricula.manage'))
                                        <a href="{{ route('admin.grading-scales.versions.edit', [$scale, $version]) }}" class="btn btn-sm btn-outline-secondary">Edit rules</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-muted text-center py-3">No versions yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @if(auth()->user()->hasPermission('curricula.manage'))
    <div class="col-lg-5">
        <div class="card erp-card">
            <div class="card-body">
                <h2 class="h6 mb-3">Add version</h2>
                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif
                <form method="POST" action="{{ route('admin.grading-scales.versions.store', $scale) }}">
                    @csrf
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label">Version *</label>
                            <input type="text" class="form-control" name="version" value="{{ old('version') }}" required maxlength="40" placeholder="2026">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Effective from</label>
                            <input type="date" class="form-control" name="effective_from" value="{{ old('effective_from') }}">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Effective to</label>
                            <input type="date" class="form-control" name="effective_to" value="{{ old('effective_to') }}">
                        </div>
                    </div>
                    <button class="btn btn-primary btn-sm" style="background:var(--erp-teal);border-color:var(--erp-teal)">Add version</button>
                    <p class="text-muted small mt-2 mb-0">Add grade rules after creating the version.</p>
                </form>
            </div>
        </div>
    </div>
    @endif
</div>
@endsection
