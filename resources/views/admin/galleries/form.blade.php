@extends('layouts.app')

@section('title', ($gallery ? 'Edit' : 'New').' gallery — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-10">
        <div class="card erp-card mb-4">
            <div class="card-body p-4">
                <h1 class="h5 mb-4">{{ $gallery ? 'Edit gallery: '.$gallery->title_en : 'New gallery' }}</h1>
                @if ($errors->any())<div class="alert alert-danger py-2">{{ $errors->first() }}</div>@endif

                <form method="POST" action="{{ $gallery ? route('admin.galleries.update', $gallery) : route('admin.galleries.store') }}">
                    @csrf
                    @if ($gallery) @method('PUT') @endif
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Title (English) *</label>
                            <input type="text" class="form-control" name="title_en" value="{{ old('title_en', $gallery?->title_en) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Title (বাংলা)</label>
                            <input type="text" class="form-control" name="title_bn" value="{{ old('title_bn', $gallery?->title_bn) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Description (EN)</label>
                            <textarea class="form-control" name="description_en" rows="2">{{ old('description_en', $gallery?->description_en) }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Description (BN)</label>
                            <textarea class="form-control" name="description_bn" rows="2">{{ old('description_bn', $gallery?->description_bn) }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Cover image</label>
                            <select class="form-select" name="cover_image_id">
                                <option value="">— First photo —</option>
                                @foreach ($media as $m)
                                    <option value="{{ $m->id }}" @selected(old('cover_image_id', $gallery?->cover_image_id) === $m->id)>{{ $m->original_name ?? $m->path }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Campus</label>
                            <select class="form-select" name="campus_id">
                                <option value="">— All campuses —</option>
                                @foreach ($campuses as $c)
                                    <option value="{{ $c->id }}" @selected(old('campus_id', $gallery?->campus_id) === $c->id)>{{ $c->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Save gallery</button>
                        <a href="{{ route('admin.galleries.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>

        @if ($gallery)
        <div class="card erp-card">
            <div class="card-header"><h2 class="h6 mb-0">Photos ({{ $gallery->items->count() }})</h2></div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.galleries.items.store', $gallery) }}" class="row g-2 align-items-end mb-4">
                    @csrf
                    <div class="col-md-4">
                        <label class="form-label">Add photo</label>
                        <select name="media_id" class="form-select" required>
                            <option value="">— Select from media library —</option>
                            @foreach ($media as $m)
                                <option value="{{ $m->id }}">{{ $m->original_name ?? $m->path }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3"><input type="text" name="caption_en" class="form-control" placeholder="Caption EN"></div>
                    <div class="col-md-3"><input type="text" name="caption_bn" class="form-control" placeholder="Caption BN"></div>
                    <div class="col-md-2"><button class="btn btn-primary w-100" style="background:var(--erp-teal);border-color:var(--erp-teal)">Add</button></div>
                </form>

                <div class="row g-2">
                    @forelse ($gallery->items as $item)
                        @if ($item->media)
                        <div class="col-6 col-md-3">
                            <div class="position-relative">
                                <img src="{{ asset('storage/'.$item->media->path) }}" class="img-fluid rounded" alt="{{ $item->caption_en }}">
                                <form method="POST" action="{{ route('admin.galleries.items.destroy', [$gallery, $item]) }}" class="position-absolute top-0 end-0 m-1"
                                      onsubmit="return confirm('Remove photo?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-danger">&times;</button>
                                </form>
                            </div>
                            @if ($item->caption_en)<div class="small text-muted mt-1">{{ $item->caption_en }}</div>@endif
                        </div>
                        @endif
                    @empty
                    <div class="col-12 text-muted">No photos yet — upload images in the Media Library first.</div>
                    @endforelse
                </div>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection
