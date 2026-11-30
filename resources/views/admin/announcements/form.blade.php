@extends('layouts.app')

@section('title', ($announcement ? 'Edit' : 'New').' announcement — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h1 class="h5 mb-4">{{ $announcement ? 'Edit announcement' : 'New announcement' }}</h1>

                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ $announcement ? route('admin.announcements.update', $announcement) : route('admin.announcements.store') }}">
                    @csrf
                    @if ($announcement) @method('PUT') @endif

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Type *</label>
                            <select class="form-select" name="type" required>
                                @foreach (['notice' => 'Notice', 'news' => 'News', 'event' => 'Event', 'circular' => 'Circular'] as $v => $l)
                                    <option value="{{ $v }}" @selected(old('type', $announcement?->type ?? 'notice') === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status *</label>
                            <select class="form-select" name="status" required>
                                @foreach (['draft' => 'Draft', 'published' => 'Published', 'archived' => 'Archived'] as $v => $l)
                                    <option value="{{ $v }}" @selected(old('status', $announcement?->status ?? 'draft') === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Published at</label>
                            <input type="datetime-local" class="form-control" name="published_at" value="{{ old('published_at', $announcement?->published_at?->format('Y-m-d\TH:i')) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Campus</label>
                            <select class="form-select" name="campus_id">
                                <option value="">— All campuses —</option>
                                @foreach ($campuses as $campus)
                                    <option value="{{ $campus->id }}" @selected(old('campus_id', $announcement?->campus_id) === $campus->id)>{{ $campus->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Academic year</label>
                            <select class="form-select" name="academic_year_id">
                                <option value="">— None —</option>
                                @foreach ($academicYears as $year)
                                    <option value="{{ $year->id }}" @selected(old('academic_year_id', $announcement?->academic_year_id) === $year->id)>{{ $year->name }} ({{ $year->starts_on->format('Y') }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Cover image</label>
                            <select class="form-select" name="cover_image_id">
                                <option value="">— None —</option>
                                @foreach ($media as $m)
                                    <option value="{{ $m->id }}" @selected(old('cover_image_id', $announcement?->cover_image_id) === $m->id)>{{ $m->original_name ?? $m->path }}</option>
                                @endforeach
                            </select>
                            <div class="form-text">Shown as a thumbnail on the public site.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Title (English) *</label>
                            <input type="text" class="form-control" name="title" value="{{ old('title', $announcement?->title) }}" required maxlength="191">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Title (Bangla)</label>
                            <input type="text" class="form-control" name="title_bn" value="{{ old('title_bn', $announcement?->title_bn) }}" maxlength="191">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Body (English) *</label>
                            <textarea class="form-control" name="body" rows="6" required maxlength="10000">{{ old('body', $announcement?->body) }}</textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Body (Bangla)</label>
                            <textarea class="form-control" name="body_bn" rows="6" maxlength="10000">{{ old('body_bn', $announcement?->body_bn) }}</textarea>
                        </div>
                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">
                            {{ $announcement ? 'Save changes' : 'Create announcement' }}
                        </button>
                        <a href="{{ route('admin.announcements.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
