@extends('layouts.app')

@section('title', 'Documents — '.config('app.name'))

@section('content')
<x-page-header>
    <x-slot name="heading">
        <h1 class="h4 mb-0">Documents</h1>
    </x-slot>
    <a href="{{ route('admin.documents.create') }}" class="btn btn-primary">New document</a>
</x-page-header>

@if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif

<div class="card erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>Title</th><th>Category</th><th>File</th><th>Downloads</th><th>Campus</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
                @forelse($documents as $doc)
                <tr>
                    <td>
                        <div class="fw-semibold">{{ $doc->title_en }}</div>
                        @if($doc->title_bn)<div class="small text-muted">{{ $doc->title_bn }}</div>@endif
                    </td>
                    <td>{{ $doc->category }}</td>
                    <td class="small">{{ $doc->file_name ?? '—' }}</td>
                    <td>{{ $doc->download_count }}</td>
                    <td>{{ $doc->campus?->name_en ?? '—' }}</td>
                    <td><span class="badge text-bg-{{ $doc->status === 'published' ? 'success' : 'secondary' }}">{{ $doc->status }}</span></td>
                    <td class="text-nowrap">
                        <a href="{{ route('admin.documents.edit', $doc) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                        <form method="POST" action="{{ route('admin.documents.destroy', $doc) }}" class="d-inline" onsubmit="return confirm('Delete this document and its file?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger">Delete</button>
                        </form>
                    </td>
                </tr>
                @empty
                <x-table-empty :colspan="7">
                    No documents yet.
                </x-table-empty>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $documents->links() }}</div>
@endsection
