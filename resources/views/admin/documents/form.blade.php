@extends('layouts.app')

@section('title', ($document ? 'Edit' : 'New').' document — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h1 class="h5 mb-4">{{ $document ? 'Edit document: '.$document->title_en : 'New document' }}</h1>

                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ $document ? route('admin.documents.update', $document) : route('admin.documents.store') }}" enctype="multipart/form-data">
                    @csrf
                    @if ($document) @method('PUT') @endif

                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Title (English) *</label>
                            <input type="text" class="form-control" name="title_en" value="{{ old('title_en', $document?->title_en) }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status *</label>
                            <select class="form-select" name="status" required>
                                @foreach (['draft' => 'Draft', 'published' => 'Published', 'archived' => 'Archived'] as $v => $l)
                                    <option value="{{ $v }}" @selected(old('status', $document?->status ?? 'draft') === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Title (বাংলা)</label>
                            <input type="text" class="form-control" name="title_bn" value="{{ old('title_bn', $document?->title_bn) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Category</label>
                            <input type="text" class="form-control" name="category" value="{{ old('category', $document?->category ?? 'general') }}" placeholder="prospectus, form, policy…">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">File {{ $document ? '' : '*' }}</label>
                            <input type="file" class="form-control" name="file" {{ $document ? '' : 'required' }}>
                            <div class="form-text">PDF, Office docs, images or ZIP — max 20 MB.{{ $document ? ' Leave empty to keep current file ('.$document->file_name.').' : '' }}</div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Audience</label>
                            <select class="form-select" name="audience">
                                @foreach (['all' => 'Everyone', 'students' => 'Students', 'parents' => 'Parents', 'staff' => 'Staff'] as $v => $l)
                                    <option value="{{ $v }}" @selected(old('audience', $document?->audience ?? 'all') === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Campus</label>
                            <select class="form-select" name="campus_id">
                                <option value="">— All campuses —</option>
                                @foreach ($campuses as $campus)
                                    <option value="{{ $campus->id }}" @selected(old('campus_id', $document?->campus_id) === $campus->id)>{{ $campus->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Description (English)</label>
                            <input type="text" class="form-control" name="description_en" value="{{ old('description_en', $document?->description_en) }}" maxlength="1000">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Description (বাংলা)</label>
                            <input type="text" class="form-control" name="description_bn" value="{{ old('description_bn', $document?->description_bn) }}" maxlength="1000">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Published at</label>
                            <input type="datetime-local" class="form-control" name="published_at" value="{{ old('published_at', $document?->published_at?->format('Y-m-d\TH:i')) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Expires at</label>
                            <input type="datetime-local" class="form-control" name="expires_at" value="{{ old('expires_at', $document?->expires_at?->format('Y-m-d\TH:i')) }}">
                        </div>
                    </div>

                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Save document</button>
                        <a href="{{ route('admin.documents.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
