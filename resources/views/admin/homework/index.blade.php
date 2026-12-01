@extends('layouts.app')

@section('title', 'Homework — '.config('app.name'))

@section('content')
<x-page-header>
    <x-slot name="heading">
        <h1 class="h4 mb-0">Homework</h1>
    </x-slot>
    @if(auth()->user()->hasPermission('teaching.manage'))
        <a href="{{ route('admin.homework.create') }}" class="btn btn-primary">New homework</a>
    @endif
</x-page-header>

<div class="card erp-card">
    <div class="card-body border-bottom">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label mb-1">Section</label>
                <select class="form-select" name="section_id">
                    <option value="">All</option>
                    @foreach ($sections as $s)
                        <option value="{{ $s->id }}" @selected(request('section_id') === $s->id)>{{ $s->class?->name_en }} / {{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto"><button class="btn btn-outline-secondary">Filter</button></div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>Title</th><th>Section</th><th>Subject</th><th>Teacher</th><th>Due</th><th></th></tr>
            </thead>
            <tbody>
                @forelse ($items as $h)
                    <tr>
                        <td class="fw-semibold"><a href="{{ route('admin.homework.show', $h) }}">{{ $h->title }}</a></td>
                        <td>{{ $h->section?->class?->name_en }} / {{ $h->section?->name }}</td>
                        <td>{{ $h->subject?->name_en }}</td>
                        <td>{{ $h->employee?->user?->profile?->full_name_en ?? '—' }}</td>
                        <td>{{ $h->due_on?->toDateString() ?? '—' }}</td>
                        <td class="text-end">
                            @if(auth()->user()->hasPermission('teaching.manage'))
                                <a href="{{ route('admin.homework.edit', $h) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                                <form method="POST" action="{{ route('admin.homework.destroy', $h) }}" class="d-inline" onsubmit="return confirm('Remove this homework?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <x-table-empty :colspan="6">
                        No homework found.
                    </x-table-empty>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($items->hasPages())
        <div class="card-body border-top">{{ $items->links() }}</div>
    @endif
</div>
@endsection
