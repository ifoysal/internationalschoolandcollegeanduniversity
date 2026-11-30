@extends('layouts.app')

@section('title', ($scale ? 'Edit' : 'New').' grading scale — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h1 class="h5 mb-4">{{ $scale ? 'Edit grading scale' : 'New grading scale' }}</h1>

                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ $scale ? route('admin.grading-scales.update', $scale) : route('admin.grading-scales.store') }}">
                    @csrf
                    @if ($scale) @method('PUT') @endif

                    <div class="mb-3">
                        <label class="form-label">Name *</label>
                        <input type="text" class="form-control" name="name" value="{{ old('name', $scale?->name) }}" required maxlength="191" placeholder="NCTB 5-point">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Curriculum version</label>
                        <select class="form-select" name="curriculum_version_id">
                            <option value="">— Institution-wide —</option>
                            @foreach ($versions as $version)
                                <option value="{{ $version->id }}" @selected(old('curriculum_version_id', $scale?->curriculum_version_id) === $version->id)>{{ $version->curriculum?->name_en }} {{ $version->version }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">
                            {{ $scale ? 'Save changes' : 'Create scale' }}
                        </button>
                        <a href="{{ route('admin.grading-scales.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
