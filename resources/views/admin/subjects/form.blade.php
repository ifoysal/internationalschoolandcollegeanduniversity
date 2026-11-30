@extends('layouts.app')

@section('title', ($subject ? 'Edit' : 'New').' subject — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h1 class="h5 mb-4">{{ $subject ? 'Edit subject' : 'New subject' }}</h1>

                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ $subject ? route('admin.subjects.update', $subject) : route('admin.subjects.store') }}">
                    @csrf
                    @if ($subject) @method('PUT') @endif

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Code *</label>
                            <input type="text" class="form-control" name="code" value="{{ old('code', $subject?->code) }}" required maxlength="40">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Category</label>
                            <select class="form-select" name="subject_category_id">
                                <option value="">— None —</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" @selected(old('subject_category_id', $subject?->subject_category_id) === $category->id)>{{ $category->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status *</label>
                            <select class="form-select" name="status" required>
                                @foreach (['active' => 'Active', 'inactive' => 'Inactive', 'archived' => 'Archived'] as $v => $l)
                                    <option value="{{ $v }}" @selected(old('status', $subject?->status ?? 'active') === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Name (English) *</label>
                            <input type="text" class="form-control" name="name_en" value="{{ old('name_en', $subject?->name_en) }}" required maxlength="191">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Name (Bangla)</label>
                            <input type="text" class="form-control" name="name_bn" value="{{ old('name_bn', $subject?->name_bn) }}" maxlength="191">
                        </div>
                        <div class="col-md-4">
                            <div class="form-check mt-4">
                                <input class="form-check-input" type="checkbox" name="is_credit_based" id="is_credit_based" value="1" @checked(old('is_credit_based', $subject?->is_credit_based))>
                                <label class="form-check-label" for="is_credit_based">Credit-based subject</label>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">
                            {{ $subject ? 'Save changes' : 'Create subject' }}
                        </button>
                        <a href="{{ route('admin.subjects.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
