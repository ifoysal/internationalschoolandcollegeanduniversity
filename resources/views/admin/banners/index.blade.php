@extends('layouts.app')

@section('title', 'Banners — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Banners</h1>
    <a href="{{ route('admin.banners.create') }}" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">New banner</a>
</div>

@if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif

<div class="card erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Title</th><th>Placement</th><th>Image</th><th>Window</th><th>Visible</th><th></th></tr></thead>
            <tbody>
                @forelse($banners as $banner)
                <tr>
                    <td>
                        <div class="fw-semibold">{{ $banner->title_en ?? '—' }}</div>
                        @if($banner->title_bn)<div class="small text-muted">{{ $banner->title_bn }}</div>@endif
                    </td>
                    <td><span class="badge text-bg-secondary">{{ $banner->placement }}</span></td>
                    <td>@if($banner->desktopImage)<img src="{{ asset('storage/'.$banner->desktopImage->path) }}" width="48" class="rounded">@else — @endif</td>
                    <td class="small">{{ $banner->starts_at?->format('d M') ?? '…' }} → {{ $banner->ends_at?->format('d M') ?? '…' }}</td>
                    <td>{!! $banner->isCurrentlyVisible() ? '<span class="badge text-bg-success">Live</span>' : '<span class="badge text-bg-secondary">Hidden</span>' !!}</td>
                    <td class="text-nowrap">
                        <a href="{{ route('admin.banners.edit', $banner) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                        <form method="POST" action="{{ route('admin.banners.destroy', $banner) }}" class="d-inline" onsubmit="return confirm('Delete?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger">Delete</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center text-muted py-4">No banners yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $banners->links() }}</div>
@endsection
