@extends('layouts.app')

@section('title', 'Books — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Library — Books</h1>
    @if(auth()->user()->hasPermission('library.manage'))
        <a href="{{ route('admin.books.create') }}" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">New book</a>
    @endif
</div>

<div class="card erp-card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small mb-1">Search</label>
                <input type="text" class="form-control form-control-sm" name="q" value="{{ request('q') }}" placeholder="Title, Bangla title or ISBN">
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1">Status</label>
                <select class="form-select form-select-sm" name="status">
                    <option value="">All</option>
                    @foreach (['active' => 'Active', 'inactive' => 'Inactive'] as $v => $l)
                        <option value="{{ $v }}" @selected(request('status') === $v)>{{ $l }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <button class="btn btn-sm btn-outline-secondary w-100">Filter</button>
            </div>
        </form>
    </div>
</div>

<div class="card erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Authors</th>
                    <th>Category</th>
                    <th>ISBN</th>
                    <th>Copies</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($books as $book)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $book->title_en }}</div>
                            @if ($book->title_bn)<div class="small text-muted">{{ $book->title_bn }}</div>@endif
                        </td>
                        <td class="small">{{ $book->authors->pluck('name')->join(', ') ?: '—' }}</td>
                        <td class="small">{{ $book->category?->name_en ?? '—' }}</td>
                        <td class="small">{{ $book->isbn ?? '—' }}</td>
                        <td><span class="badge bg-success">{{ $book->available_copies_count }}</span> / {{ $book->copies->count() }}</td>
                        <td><span class="badge bg-{{ $book->status === 'active' ? 'success' : 'secondary' }}">{{ $book->status }}</span></td>
                        <td class="text-end">
                            @if(auth()->user()->hasPermission('library.manage'))
                                <a href="{{ route('admin.books.edit', $book) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No books found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($books->hasPages())
        <div class="card-body border-top">{{ $books->links() }}</div>
    @endif
</div>
@endsection
