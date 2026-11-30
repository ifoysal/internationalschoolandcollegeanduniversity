@extends('layouts.app')

@section('title', 'FAQs — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">FAQs</h1>
    <a href="{{ route('admin.faqs.create') }}" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">New FAQ</a>
</div>

@if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif

<div class="card erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>Question</th><th>Scope</th><th>Order</th><th>Visible</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
                @forelse($faqs as $faq)
                <tr>
                    <td>
                        <div class="fw-semibold">{{ $faq->question_en }}</div>
                        @if($faq->question_bn)<div class="small text-muted">{{ $faq->question_bn }}</div>@endif
                    </td>
                    <td>{{ $faq->scope_type }}</td>
                    <td>{{ $faq->sort_order }}</td>
                    <td>{!! $faq->is_visible ? '<span class="badge text-bg-success">Yes</span>' : '<span class="badge text-bg-secondary">No</span>' !!}</td>
                    <td><span class="badge text-bg-{{ $faq->status === 'published' ? 'success' : 'secondary' }}">{{ $faq->status }}</span></td>
                    <td class="text-nowrap">
                        <a href="{{ route('admin.faqs.edit', $faq) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                        <form method="POST" action="{{ route('admin.faqs.destroy', $faq) }}" class="d-inline" onsubmit="return confirm('Delete this FAQ?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger">Delete</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center text-muted py-4">No FAQs yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $faqs->links() }}</div>
@endsection
