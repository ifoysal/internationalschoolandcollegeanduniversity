@extends('layouts.app')

@section('title', ($page ? 'Edit' : 'New').' page — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-10">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h1 class="h5 mb-4">{{ $page ? 'Edit page: '.$page->title_en : 'New CMS page' }}</h1>

                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ $page ? route('admin.cms-pages.update', $page) : route('admin.cms-pages.store') }}">
                    @csrf
                    @if ($page) @method('PUT') @endif

                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label">Type *</label>
                            <select class="form-select" name="type" required>
                                @foreach (['page' => 'Page', 'about' => 'About', 'admission' => 'Admission', 'policy' => 'Policy', 'student_life' => 'Student Life', 'research' => 'Research', 'landing' => 'Landing'] as $v => $l)
                                    <option value="{{ $v }}" @selected(old('type', $page?->type ?? 'page') === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Status *</label>
                            <select class="form-select" name="status" required>
                                @foreach (['draft' => 'Draft', 'pending_review' => 'Pending Review', 'approved' => 'Approved', 'scheduled' => 'Scheduled', 'published' => 'Published', 'archived' => 'Archived', 'rejected' => 'Rejected'] as $v => $l)
                                    <option value="{{ $v }}" @selected(old('status', $page?->status ?? 'draft') === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Slug</label>
                            <input type="text" class="form-control" name="slug" value="{{ old('slug', $page?->slug) }}" placeholder="auto-generated">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Sort order</label>
                            <input type="number" class="form-control" name="sort_order" value="{{ old('sort_order', $page?->sort_order ?? 0) }}" min="0">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Title (English) *</label>
                            <input type="text" class="form-control" name="title_en" value="{{ old('title_en', $page?->title_en) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Title (বাংলা)</label>
                            <input type="text" class="form-control" name="title_bn" value="{{ old('title_bn', $page?->title_bn) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Excerpt (English)</label>
                            <textarea class="form-control" name="excerpt_en" rows="2">{{ old('excerpt_en', $page?->excerpt_en) }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Excerpt (বাংলা)</label>
                            <textarea class="form-control" name="excerpt_bn" rows="2">{{ old('excerpt_bn', $page?->excerpt_bn) }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Body (English)</label>
                            <textarea class="form-control" name="body_en" rows="8">{{ old('body_en', $page?->body_en) }}</textarea>
                            <div class="form-text">Plain text / limited HTML. Scripts are not rendered.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Body (বাংলা)</label>
                            <textarea class="form-control" name="body_bn" rows="8">{{ old('body_bn', $page?->body_bn) }}</textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Parent page</label>
                            <select class="form-select" name="parent_id">
                                <option value="">— None —</option>
                                @foreach ($parents as $parent)
                                    <option value="{{ $parent->id }}" @selected(old('parent_id', $page?->parent_id) === $parent->id)>{{ $parent->title_en }} ({{ $parent->type }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Template</label>
                            <select class="form-select" name="template">
                                @foreach (['default' => 'Default', 'wide' => 'Wide', 'landing' => 'Landing'] as $v => $l)
                                    <option value="{{ $v }}" @selected(old('template', $page?->template ?? 'default') === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Cover image</label>
                            <select class="form-select" name="cover_image_id">
                                <option value="">— None —</option>
                                @foreach ($media as $m)
                                    <option value="{{ $m->id }}" @selected(old('cover_image_id', $page?->cover_image_id) === $m->id)>{{ $m->original_name ?? $m->path }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Campus scope</label>
                            <select class="form-select" name="campus_id">
                                <option value="">— All campuses —</option>
                                @foreach ($campuses as $campus)
                                    <option value="{{ $campus->id }}" @selected(old('campus_id', $page?->campus_id) === $campus->id)>{{ $campus->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Education level</label>
                            <select class="form-select" name="education_level_id">
                                <option value="">— All levels —</option>
                                @foreach ($levels as $level)
                                    <option value="{{ $level->id }}" @selected(old('education_level_id', $page?->education_level_id) === $level->id)>{{ $level->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Published at</label>
                            <input type="datetime-local" class="form-control" name="published_at" value="{{ old('published_at', $page?->published_at?->format('Y-m-d\TH:i')) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Expires at</label>
                            <input type="datetime-local" class="form-control" name="expires_at" value="{{ old('expires_at', $page?->expires_at?->format('Y-m-d\TH:i')) }}">
                        </div>
                    </div>

                    <h2 class="h6 mt-4 mb-3">SEO</h2>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">SEO title (EN)</label>
                            <input type="text" class="form-control" name="seo_title_en" value="{{ old('seo_title_en', $page?->seo_title_en) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">SEO title (BN)</label>
                            <input type="text" class="form-control" name="seo_title_bn" value="{{ old('seo_title_bn', $page?->seo_title_bn) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">SEO description (EN)</label>
                            <input type="text" class="form-control" name="seo_description_en" value="{{ old('seo_description_en', $page?->seo_description_en) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">SEO description (BN)</label>
                            <input type="text" class="form-control" name="seo_description_bn" value="{{ old('seo_description_bn', $page?->seo_description_bn) }}">
                        </div>
                    </div>

                    <div class="mt-4 d-flex gap-2 flex-wrap">
                        <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Save page</button>
                        @if ($page)
                            @if(auth()->user()->hasPermission('website.pages.update') && $page->status !== 'pending_review')
                                <form method="POST" action="{{ route('admin.cms-pages.submit-review', $page) }}" class="d-inline">
                                    @csrf
                                    <button class="btn btn-outline-warning">Submit for review</button>
                                </form>
                            @endif
                            @if(auth()->user()->hasPermission('website.approvals.manage') && $page->status === 'pending_review')
                                <form method="POST" action="{{ route('admin.cms-pages.review', $page) }}" class="d-inline-flex gap-1">
                                    @csrf
                                    <input type="hidden" name="decision" value="approved">
                                    <button class="btn btn-success">Approve</button>
                                </form>
                                <form method="POST" action="{{ route('admin.cms-pages.review', $page) }}" class="d-inline-flex gap-1"
                                      onsubmit="return confirm('Reject and return to draft?')">
                                    @csrf
                                    <input type="hidden" name="decision" value="rejected">
                                    <button class="btn btn-outline-danger">Reject</button>
                                </form>
                            @endif
                        @endif
                        <a href="{{ route('admin.cms-pages.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>

        @if ($page && isset($revisions) && $revisions->isNotEmpty())
        <div class="card erp-card mt-4">
            <div class="card-header"><h2 class="h6 mb-0">Revision history</h2></div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Version</th><th>Editor</th><th>Status at save</th><th>Date</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($revisions as $rev)
                        <tr>
                            <td>v{{ $rev->version_no }}</td>
                            <td>{{ $rev->editor?->name ?? '—' }}</td>
                            <td><span class="badge text-bg-secondary">{{ $rev->snapshot['status'] ?? '—' }}</span></td>
                            <td class="small text-muted">{{ $rev->created_at->format('d M Y H:i') }}</td>
                            <td>
                                <form method="POST" action="{{ route('admin.cms-pages.revisions.restore', [$page, $rev]) }}"
                                      onsubmit="return confirm('Restore this revision? Current content will be saved as a new revision first.')">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-primary">Restore</button>
                                </form>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection
