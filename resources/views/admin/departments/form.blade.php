@extends('layouts.app')

@section('title', ($department ? 'Edit' : 'New').' department — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h1 class="h5 mb-4">{{ $department ? 'Edit department' : 'New department' }}</h1>

                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ $department ? route('admin.departments.update', $department) : route('admin.departments.store') }}">
                    @csrf
                    @if ($department) @method('PUT') @endif

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Campus *</label>
                            <select class="form-select" name="campus_id" id="campus_id" required>
                                @foreach ($campuses as $campus)
                                    <option value="{{ $campus->id }}" @selected(old('campus_id', $department?->campus_id) === $campus->id)>{{ $campus->code }} — {{ $campus->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Code *</label>
                            <input type="text" class="form-control" name="code" value="{{ old('code', $department?->code) }}" required maxlength="30">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Faculty</label>
                            <select class="form-select" name="faculty_id" id="faculty_id">
                                <option value="">— None —</option>
                                @foreach ($faculties as $faculty)
                                    <option value="{{ $faculty->id }}" @selected(old('faculty_id', $department?->faculty_id) === $faculty->id)>{{ $faculty->code }} — {{ $faculty->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Name (English) *</label>
                            <input type="text" class="form-control" name="name_en" value="{{ old('name_en', $department?->name_en) }}" required maxlength="191">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Name (Bangla)</label>
                            <input type="text" class="form-control" name="name_bn" value="{{ old('name_bn', $department?->name_bn) }}" maxlength="191">
                        </div>
                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">
                            {{ $department ? 'Save changes' : 'Create department' }}
                        </button>
                        <a href="{{ route('admin.departments.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
