@extends('layouts.app')

@section('title', ($book ? 'Edit' : 'New').' book — '.config('app.name'))

@section('content')
@php $canManage = auth()->user()->hasPermission('library.manage'); @endphp
<div class="row justify-content-center">
    <div class="col-lg-10">
        <div class="card erp-card mb-3">
            <div class="card-body p-4">
                <h1 class="h5 mb-4">{{ $book ? 'Edit book' : 'New book' }}</h1>

                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ $book ? route('admin.books.update', $book) : route('admin.books.store') }}">
                    @csrf
                    @if ($book) @method('PUT') @endif

                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Title (English) *</label>
                            <input type="text" class="form-control" name="title_en" value="{{ old('title_en', $book?->title_en) }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Title (Bangla)</label>
                            <input type="text" class="form-control" name="title_bn" value="{{ old('title_bn', $book?->title_bn) }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">ISBN</label>
                            <input type="text" class="form-control" name="isbn" value="{{ old('isbn', $book?->isbn) }}" maxlength="20">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Publication year</label>
                            <input type="number" class="form-control" name="publication_year" value="{{ old('publication_year', $book?->publication_year) }}" min="1000" max="2100">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Edition</label>
                            <input type="text" class="form-control" name="edition" value="{{ old('edition', $book?->edition) }}" maxlength="20">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Language</label>
                            <input type="text" class="form-control" name="language" value="{{ old('language', $book?->language ?? 'en') }}" maxlength="10">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Category</label>
                            <select class="form-select" name="category_id">
                                <option value="">— None —</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" @selected(old('category_id', $book?->category_id) === $category->id)>{{ $category->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Publisher</label>
                            <select class="form-select" name="publisher_id">
                                <option value="">— None —</option>
                                @foreach ($publishers as $publisher)
                                    <option value="{{ $publisher->id }}" @selected(old('publisher_id', $book?->publisher_id) === $publisher->id)>{{ $publisher->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Home branch</label>
                            <select class="form-select" name="library_branch_id">
                                <option value="">— None —</option>
                                @foreach ($branches as $branch)
                                    <option value="{{ $branch->id }}" @selected(old('library_branch_id', $book?->library_branch_id) === $branch->id)>{{ $branch->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status *</label>
                            <select class="form-select" name="status" required>
                                @foreach (['active' => 'Active', 'inactive' => 'Inactive'] as $v => $l)
                                    <option value="{{ $v }}" @selected(old('status', $book?->status ?? 'active') === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Pages</label>
                            <input type="number" class="form-control" name="pages" value="{{ old('pages', $book?->pages) }}" min="1" max="100000">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Cover image</label>
                            <select class="form-select" name="cover_image_id">
                                <option value="">— None —</option>
                                @foreach ($media as $m)
                                    <option value="{{ $m->id }}" @selected(old('cover_image_id', $book?->cover_image_id) === $m->id)>{{ $m->original_name ?? $m->path }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Authors</label>
                            <div class="row">
                                @foreach ($authors as $author)
                                    <div class="col-md-4">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="author_ids[]" value="{{ $author->id }}" id="author_{{ $author->id }}"
                                                @checked(in_array($author->id, old('author_ids', $selectedAuthorIds ?? [])))>
                                            <label class="form-check-label" for="author_{{ $author->id }}">{{ $author->name }}</label>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            @if ($authors->isEmpty())<div class="form-text">No authors yet — add them under Library → Masters.</div>@endif
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Description (English)</label>
                            <textarea class="form-control" name="description_en" rows="3">{{ old('description_en', $book?->description_en) }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Description (Bangla)</label>
                            <textarea class="form-control" name="description_bn" rows="3">{{ old('description_bn', $book?->description_bn) }}</textarea>
                        </div>
                    </div>

                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">{{ $book ? 'Save changes' : 'Create book' }}</button>
                        <a href="{{ route('admin.books.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>

        @if ($book)
        <div class="card erp-card">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h6 mb-0">Copies ({{ $book->copies->count() }})</h2>
                </div>
                @if ($canManage)
                <form method="POST" action="{{ route('admin.books.copies.store', $book) }}" class="row g-2 align-items-end mb-3">
                    @csrf
                    <div class="col-md-2">
                        <label class="form-label small mb-1">Branch *</label>
                        <select class="form-select form-select-sm" name="library_branch_id" required>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" @selected($branch->id === $book->library_branch_id)>{{ $branch->name_en }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small mb-1">Accession no. *</label>
                        <input type="text" class="form-control form-control-sm" name="accession_no" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small mb-1">Barcode</label>
                        <input type="text" class="form-control form-control-sm" name="barcode">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small mb-1">Condition</label>
                        <select class="form-select form-select-sm" name="condition">
                            @foreach (['new' => 'New', 'good' => 'Good', 'fair' => 'Fair', 'poor' => 'Poor'] as $v => $l)
                                <option value="{{ $v }}">{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small mb-1">Acquired on</label>
                        <input type="date" class="form-control form-control-sm" name="acquired_on">
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-sm btn-primary w-100" style="background:var(--erp-teal);border-color:var(--erp-teal)">Add copy</button>
                    </div>
                </form>
                @endif

                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Branch</th><th>Accession</th><th>Barcode</th><th>Status</th><th>Condition</th><th>Acquired</th><th></th></tr></thead>
                        <tbody>
                            @forelse ($book->copies as $copy)
                                <tr>
                                    <td>{{ $copy->branch?->name_en }}</td>
                                    <td>{{ $copy->accession_no }}</td>
                                    <td>{{ $copy->barcode ?? '—' }}</td>
                                    <td><span class="badge bg-{{ $copy->status === 'available' ? 'success' : ($copy->status === 'issued' ? 'info' : 'danger') }}">{{ $copy->status }}</span></td>
                                    <td>{{ $copy->condition }}</td>
                                    <td>{{ $copy->acquired_on?->format('d M Y') ?? '—' }}</td>
                                    <td class="text-end">
                                        @if ($canManage && $copy->status !== 'issued')
                                            <form method="POST" action="{{ route('admin.books.copies.destroy', [$book, $copy]) }}" class="d-inline" onsubmit="return confirm('Remove this copy?')">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger">Remove</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-muted py-3">No copies yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection
