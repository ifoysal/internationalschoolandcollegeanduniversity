@extends('layouts.app')

@section('title', 'Leadership Messages — '.config('app.name'))

@section('content')
<x-page-header>
    <x-slot name="heading">
        <h1 class="h4 mb-0">Leadership Messages</h1>
    </x-slot>
    <a href="{{ route('admin.leadership.create') }}" class="btn btn-primary">New message</a>
</x-page-header>

@if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif

<div class="card erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Person</th><th>Designation</th><th>Page</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse($items as $item)
                <tr>
                    <td class="fw-semibold">{{ $item->person_name }}</td>
                    <td>{{ $item->designation_en }}</td>
                    <td>{{ $item->page_slug ?? '—' }}</td>
                    <td><span class="badge text-bg-{{ $item->status === 'published' ? 'success' : 'secondary' }}">{{ $item->status }}</span></td>
                    <td class="text-nowrap">
                        <a href="{{ route('admin.leadership.edit', $item) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                        <form method="POST" action="{{ route('admin.leadership.destroy', $item) }}" class="d-inline" onsubmit="return confirm('Delete?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger">Delete</button>
                        </form>
                    </td>
                </tr>
                @empty
                <x-table-empty :colspan="5">
                    No leadership messages yet.
                </x-table-empty>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $items->links() }}</div>
@endsection
