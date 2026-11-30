@extends('layouts.app')

@section('title', 'Galleries — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Galleries</h1>
    <a href="{{ route('admin.galleries.create') }}" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">New gallery</a>
</div>

@if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif

<div class="card erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Title</th><th>Photos</th><th>Campus</th><th>Slug</th><th></th></tr></thead>
            <tbody>
                @forelse($galleries as $g)
                <tr>
                    <td>
                        <div class="fw-semibold">{{ $g->title_en }}</div>
                        @if($g->title_bn)<div class="small text-muted">{{ $g->title_bn }}</div>@endif
                    </td>
                    <td>{{ $g->items_count }}</td>
                    <td>{{ $g->campus?->name_en ?? '—' }}</td>
                    <td class="small text-muted">{{ $g->slug }}</td>
                    <td class="text-nowrap">
                        <a href="{{ route('admin.galleries.edit', $g) }}" class="btn btn-sm btn-outline-primary">Manage</a>
                        <a href="{{ route('public.gallery.show', $g) }}" target="_blank" class="btn btn-sm btn-outline-secondary">View</a>
                        <form method="POST" action="{{ route('admin.galleries.destroy', $g) }}" class="d-inline" onsubmit="return confirm('Delete this gallery and its items?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger">Delete</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" class="text-center text-muted py-4">No galleries yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $galleries->links() }}</div>
@endsection
