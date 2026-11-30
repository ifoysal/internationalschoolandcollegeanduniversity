@extends('layouts.app')

@section('title', ($item ? 'Edit' : 'New').' leadership message — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-10">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h1 class="h5 mb-4">{{ $item ? 'Edit leadership message' : 'New leadership message' }}</h1>
                @if ($errors->any())<div class="alert alert-danger py-2">{{ $errors->first() }}</div>@endif

                <form method="POST" action="{{ $item ? route('admin.leadership.update', $item) : route('admin.leadership.store') }}">
                    @csrf
                    @if ($item) @method('PUT') @endif
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Name *</label>
                            <input type="text" class="form-control" name="person_name" value="{{ old('person_name', $item?->person_name) }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Designation (EN) *</label>
                            <input type="text" class="form-control" name="designation_en" value="{{ old('designation_en', $item?->designation_en) }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Designation (BN)</label>
                            <input type="text" class="form-control" name="designation_bn" value="{{ old('designation_bn', $item?->designation_bn) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Intro (EN)</label>
                            <textarea class="form-control" name="intro_en" rows="2">{{ old('intro_en', $item?->intro_en) }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Intro (BN)</label>
                            <textarea class="form-control" name="intro_bn" rows="2">{{ old('intro_bn', $item?->intro_bn) }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Message (EN)</label>
                            <textarea class="form-control" name="message_en" rows="8">{{ old('message_en', $item?->message_en) }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Message (BN)</label>
                            <textarea class="form-control" name="message_bn" rows="8">{{ old('message_bn', $item?->message_bn) }}</textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Photo</label>
                            <select class="form-select" name="photo_id">
                                <option value="">— None —</option>
                                @foreach ($media as $m)
                                    <option value="{{ $m->id }}" @selected(old('photo_id', $item?->photo_id) === $m->id)>{{ $m->original_name ?? $m->path }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Page slug</label>
                            <input type="text" class="form-control" name="page_slug" value="{{ old('page_slug', $item?->page_slug) }}" placeholder="about, home…">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status *</label>
                            <select class="form-select" name="status" required>
                                @foreach (['draft' => 'Draft', 'published' => 'Published', 'archived' => 'Archived'] as $v => $l)
                                    <option value="{{ $v }}" @selected(old('status', $item?->status ?? 'draft') === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Save</button>
                        <a href="{{ route('admin.leadership.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
