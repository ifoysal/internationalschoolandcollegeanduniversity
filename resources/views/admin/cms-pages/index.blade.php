@extends('layouts.app')

@section('title', 'CMS Pages — '.config('app.name'))

@section('content')
<x-page-header>
    <x-slot name="heading">
        <h1 class="h4 mb-0">CMS Pages</h1>
    </x-slot>
    <a href="{{ route('admin.cms-pages.create') }}" class="btn btn-primary">New page</a>
</x-page-header>

<div class="card erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Type</th>
                    <th>Slug</th>
                    <th>Campus</th>
                    <th>Status</th>
                    <th>Published</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pages as $page)
                    <tr>
                        <td>
                            {{ $page->title_en }}
                            @if ($page->title_bn)<div class="small text-muted">{{ $page->title_bn }}</div>@endif
                        </td>
                        <td><span class="badge bg-secondary">{{ $page->type }}</span></td>
                        <td><code class="small">{{ $page->slug }}</code></td>
                        <td>{{ $page->campus?->name_en ?? '—' }}</td>
                        <td><span class="badge bg-{{ $page->status === 'published' ? 'success' : 'secondary' }}">{{ $page->status }}</span></td>
                        <td>{{ $page->published_at?->format('d M Y') ?? '—' }}</td>
                        <td class="text-end">
                            <a href="{{ route('admin.cms-pages.edit', $page) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                            @if ($page->isLive())
                                <a href="{{ route('public.pages.show', $page) }}" target="_blank" class="btn btn-sm btn-outline-primary">View</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <x-table-empty :colspan="7">
                        No CMS pages yet.
                    </x-table-empty>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-body">{{ $pages->links() }}</div>
</div>
@endsection
