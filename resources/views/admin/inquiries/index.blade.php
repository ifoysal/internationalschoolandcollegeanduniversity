@extends('layouts.app')

@section('title', 'Admission Inquiries — '.config('app.name'))

@section('content')
<x-page-header>
    <x-slot name="heading">
        <h1 class="h4 mb-0">Admission Inquiries</h1>
    </x-slot>
</x-page-header>

<div class="card erp-card">
    <div class="card-body border-bottom">
        <form method="GET" class="d-flex gap-2 align-items-center">
            <select name="status" class="form-select" style="max-width:220px" onchange="this.form.submit()">
                <option value="">All statuses</option>
                @foreach($statuses as $s)
                    <option value="{{ $s }}" @selected($currentStatus === $s)>{{ ucfirst(str_replace('_', ' ', $s)) }}</option>
                @endforeach
            </select>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>Name</th><th>Phone</th><th>Program</th><th>Campus</th><th>Status</th><th>Assignee</th><th>Received</th><th></th></tr>
            </thead>
            <tbody>
                @forelse($inquiries as $inquiry)
                <tr>
                    <td>{{ $inquiry->name }}</td>
                    <td>{{ $inquiry->phone }}</td>
                    <td>{{ $inquiry->program?->name_en ?? '—' }}</td>
                    <td>{{ $inquiry->campus?->name_en ?? '—' }}</td>
                    <td><span class="badge text-bg-secondary">{{ ucfirst(str_replace('_', ' ', $inquiry->status)) }}</span></td>
                    <td>{{ $inquiry->assignee?->display_name ?? '—' }}</td>
                    <td class="text-muted small">{{ $inquiry->created_at->format('d M Y') }}</td>
                    <td><a href="{{ route('admin.inquiries.show', $inquiry) }}" class="btn btn-sm btn-outline-primary">View</a></td>
                </tr>
                @empty
                <x-table-empty :colspan="8">
                    No inquiries yet.
                </x-table-empty>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $inquiries->links() }}</div>
@endsection
