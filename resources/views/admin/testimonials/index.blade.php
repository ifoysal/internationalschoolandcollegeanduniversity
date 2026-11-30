@extends('layouts.app')

@section('title', 'Testimonials — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Testimonials</h1>
    <a href="{{ route('admin.testimonials.create') }}" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">New testimonial</a>
</div>

@if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif

<div class="card erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Person</th><th>Quote</th><th>Verified</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse($items as $item)
                <tr>
                    <td><div class="fw-semibold">{{ $item->person_name }}</div><div class="small text-muted">{{ $item->role }}</div></td>
                    <td class="small">{{ Str::limit($item->quote_en, 80) }}</td>
                    <td>{!! $item->is_verified ? '<span class="badge text-bg-success">Yes</span>' : '<span class="badge text-bg-secondary">No</span>' !!}</td>
                    <td><span class="badge text-bg-{{ $item->status === 'published' ? 'success' : 'secondary' }}">{{ $item->status }}</span></td>
                    <td class="text-nowrap">
                        <a href="{{ route('admin.testimonials.edit', $item) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                        <form method="POST" action="{{ route('admin.testimonials.destroy', $item) }}" class="d-inline" onsubmit="return confirm('Delete?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger">Delete</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" class="text-center text-muted py-4">No testimonials yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $items->links() }}</div>
@endsection
