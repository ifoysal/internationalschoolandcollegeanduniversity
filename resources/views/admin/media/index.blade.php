@extends('layouts.app')

@section('title', 'Media Library')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0">Media Library</h1>
</div>

@if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
@if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

<div class="card erp-card mb-4">
    <div class="card-header"><h2 class="h5 mb-0">Upload file</h2></div>
    <div class="card-body">
        <form method="POST" action="{{ route('admin.media.store') }}" enctype="multipart/form-data" class="row g-3">
            @csrf
            <div class="col-md-4">
                <label class="form-label">File <span class="text-danger">*</span></label>
                <input type="file" name="file" class="form-control" accept="image/*,.pdf" required>
                <div class="form-text">Images (jpg/png/webp/gif/svg) or PDF, max 10 MB.</div>
            </div>
            <div class="col-md-2">
                <label class="form-label">Kind</label>
                <select name="kind" class="form-select">
                    <option value="">Auto-detect</option>
                    <option value="image">Image</option>
                    <option value="document">Document</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Alt text (English)</label>
                <input type="text" name="alt_en" class="form-control" maxlength="255">
            </div>
            <div class="col-md-3">
                <label class="form-label">Alt text (বাংলা)</label>
                <input type="text" name="alt_bn" class="form-control" maxlength="255">
            </div>
            <div class="col-md-4">
                <label class="form-label">Caption (English)</label>
                <input type="text" name="caption_en" class="form-control" maxlength="1000">
            </div>
            <div class="col-md-4">
                <label class="form-label">Caption (বাংলা)</label>
                <input type="text" name="caption_bn" class="form-control" maxlength="1000">
            </div>
            <div class="col-md-4">
                <label class="form-label">Credit</label>
                <input type="text" name="credit" class="form-control" maxlength="255">
                <button type="submit" class="btn btn-primary mt-3">Upload</button>
            </div>
        </form>
    </div>
</div>

<div class="row g-3">
    @forelse($media as $item)
    <div class="col-6 col-md-4 col-lg-3">
        <div class="card erp-card h-100">
            <div class="ratio ratio-4x3 bg-light">
                @if($item->kind === 'image')
                    <img src="{{ route('public.media.show', $item) }}" alt="{{ $item->alt_en }}" class="object-fit-cover">
                @else
                    <div class="d-flex align-items-center justify-content-center text-muted">
                        <i class="bi bi-file-earmark-pdf fs-1"></i>
                    </div>
                @endif
            </div>
            <div class="card-body p-2">
                <div class="small text-truncate" title="{{ $item->original_name }}">{{ $item->original_name }}</div>
                <div class="text-muted" style="font-size:.75rem">
                    {{ $item->width }}×{{ $item->height }} · {{ number_format($item->size_bytes / 1024, 0) }} KB
                    @if($item->usage_count > 0) · used {{ $item->usage_count }}× @endif
                </div>
                <details class="mt-2">
                    <summary class="small">Edit alt/caption</summary>
                    <form method="POST" action="{{ route('admin.media.update', $item) }}" class="mt-2">
                        @csrf @method('PUT')
                        <input type="text" name="alt_en" class="form-control form-control-sm mb-1" placeholder="Alt EN" value="{{ $item->alt_en }}">
                        <input type="text" name="alt_bn" class="form-control form-control-sm mb-1" placeholder="Alt BN" value="{{ $item->alt_bn }}">
                        <input type="text" name="caption_en" class="form-control form-control-sm mb-1" placeholder="Caption EN" value="{{ $item->caption_en }}">
                        <input type="text" name="caption_bn" class="form-control form-control-sm mb-1" placeholder="Caption BN" value="{{ $item->caption_bn }}">
                        <input type="text" name="credit" class="form-control form-control-sm mb-2" placeholder="Credit" value="{{ $item->credit }}">
                        <button class="btn btn-sm btn-outline-primary">Save</button>
                    </form>
                </details>
                <form method="POST" action="{{ route('admin.media.destroy', $item) }}" class="mt-2"
                      onsubmit="return confirm('Delete this file?')">
                    @csrf @method('DELETE')
                    <button class="btn btn-sm btn-outline-danger" @disabled($item->usage_count > 0)>Delete</button>
                </form>
            </div>
        </div>
    </div>
    @empty
    <div class="col-12"><div class="card erp-card"><div class="card-body text-muted">No media uploaded yet.</div></div></div>
    @endforelse
</div>

<div class="mt-4">{{ $media->links() }}</div>
@endsection
