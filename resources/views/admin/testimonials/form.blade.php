@extends('layouts.app')

@section('title', ($item ? 'Edit' : 'New').' testimonial — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h1 class="h5 mb-4">{{ $item ? 'Edit testimonial' : 'New testimonial' }}</h1>
                @if ($errors->any())<div class="alert alert-danger py-2">{{ $errors->first() }}</div>@endif

                <form method="POST" action="{{ $item ? route('admin.testimonials.update', $item) : route('admin.testimonials.store') }}">
                    @csrf
                    @if ($item) @method('PUT') @endif
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Name *</label>
                            <input type="text" class="form-control" name="person_name" value="{{ old('person_name', $item?->person_name) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Role / Title</label>
                            <input type="text" class="form-control" name="role" value="{{ old('role', $item?->role) }}" placeholder="Parent, Alumnus, Student…">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">Quote (English) *</label>
                            <textarea class="form-control" name="quote_en" rows="4" required>{{ old('quote_en', $item?->quote_en) }}</textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status *</label>
                            <select class="form-select" name="status" required>
                                @foreach (['draft' => 'Draft', 'published' => 'Published', 'archived' => 'Archived'] as $v => $l)
                                    <option value="{{ $v }}" @selected(old('status', $item?->status ?? 'draft') === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">Quote (বাংলা)</label>
                            <textarea class="form-control" name="quote_bn" rows="4">{{ old('quote_bn', $item?->quote_bn) }}</textarea>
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
                            <label class="form-label">Published at</label>
                            <input type="datetime-local" class="form-control" name="published_at" value="{{ old('published_at', $item?->published_at?->format('Y-m-d\TH:i')) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Expires at</label>
                            <input type="datetime-local" class="form-control" name="expires_at" value="{{ old('expires_at', $item?->expires_at?->format('Y-m-d\TH:i')) }}">
                        </div>
                        <div class="col-md-4 d-flex align-items-end">
                            <div class="form-check mb-2">
                                <input type="checkbox" class="form-check-input" name="is_verified" value="1" id="ver" @checked(old('is_verified', $item?->is_verified))>
                                <label class="form-check-label" for="ver">Verified</label>
                            </div>
                        </div>
                    </div>
                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Save</button>
                        <a href="{{ route('admin.testimonials.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
