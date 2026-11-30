@extends('layouts.app')

@section('title', ($designation ? 'Edit' : 'New').' designation — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h1 class="h5 mb-4">{{ $designation ? 'Edit designation' : 'New designation' }}</h1>

                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ $designation ? route('admin.designations.update', $designation) : route('admin.designations.store') }}">
                    @csrf
                    @if ($designation) @method('PUT') @endif

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Code *</label>
                            <input type="text" class="form-control" name="code" value="{{ old('code', $designation?->code) }}" required maxlength="30">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Name (English) *</label>
                            <input type="text" class="form-control" name="name_en" value="{{ old('name_en', $designation?->name_en) }}" required maxlength="191">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Name (Bangla)</label>
                            <input type="text" class="form-control" name="name_bn" value="{{ old('name_bn', $designation?->name_bn) }}" maxlength="191">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status *</label>
                            <select class="form-select" name="status" required>
                                <option value="active" @selected(old('status', $designation?->status ?? 'active') === 'active')>Active</option>
                                <option value="inactive" @selected(old('status', $designation?->status) === 'inactive')>Inactive</option>
                            </select>
                        </div>
                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">
                            {{ $designation ? 'Save changes' : 'Create designation' }}
                        </button>
                        <a href="{{ route('admin.designations.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
