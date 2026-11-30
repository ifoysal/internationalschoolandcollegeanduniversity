@extends('layouts.app')

@section('title', ($faculty ? 'Edit' : 'New').' faculty — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h1 class="h5 mb-4">{{ $faculty ? 'Edit faculty' : 'New faculty' }}</h1>

                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ $faculty ? route('admin.faculties.update', $faculty) : route('admin.faculties.store') }}">
                    @csrf
                    @if ($faculty) @method('PUT') @endif

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Campus *</label>
                            <select class="form-select" name="campus_id" required>
                                @foreach ($campuses as $campus)
                                    <option value="{{ $campus->id }}" @selected(old('campus_id', $faculty?->campus_id) === $campus->id)>{{ $campus->code }} — {{ $campus->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Code *</label>
                            <input type="text" class="form-control" name="code" value="{{ old('code', $faculty?->code) }}" required maxlength="30">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">&nbsp;</label>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Name (English) *</label>
                            <input type="text" class="form-control" name="name_en" value="{{ old('name_en', $faculty?->name_en) }}" required maxlength="191">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Name (Bangla)</label>
                            <input type="text" class="form-control" name="name_bn" value="{{ old('name_bn', $faculty?->name_bn) }}" maxlength="191">
                        </div>
                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">
                            {{ $faculty ? 'Save changes' : 'Create faculty' }}
                        </button>
                        <a href="{{ route('admin.faculties.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
