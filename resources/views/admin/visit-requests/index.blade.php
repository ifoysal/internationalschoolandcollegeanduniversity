@extends('layouts.app')

@section('title', 'Campus Visit Requests — '.config('app.name'))

@section('content')
<x-page-header>
    <x-slot name="heading">
        <h1 class="h4 mb-0">Campus Visit Requests</h1>
    </x-slot>
</x-page-header>

<div class="card erp-card">
    <div class="card-body border-bottom">
        <form method="GET" class="d-flex gap-2 align-items-center flex-wrap">
            <select name="status" class="form-select" style="max-width:200px" onchange="this.form.submit()">
                <option value="">All statuses</option>
                @foreach($statuses as $s)
                    <option value="{{ $s }}" @selected($currentStatus === $s)>{{ ucfirst(str_replace('_', ' ', $s)) }}</option>
                @endforeach
            </select>
            <select name="campus" class="form-select" style="max-width:220px" onchange="this.form.submit()">
                <option value="">All campuses</option>
                @foreach($campuses as $c)
                    <option value="{{ $c->id }}" @selected($currentCampus === $c->id)>{{ $c->name_en }}</option>
                @endforeach
            </select>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>Name</th><th>Phone</th><th>Campus</th><th>Preferred</th><th>Party</th><th>Status</th><th>Requested</th><th></th></tr>
            </thead>
            <tbody>
                @forelse($visits as $visit)
                <tr>
                    <td>{{ $visit->name }}</td>
                    <td>{{ $visit->phone }}</td>
                    <td>{{ $visit->campus?->name_en ?? '—' }}</td>
                    <td class="small">{{ $visit->preferred_date?->format('d M Y') ?? '—' }} {{ $visit->preferred_time }}</td>
                    <td>{{ $visit->party_size ?? '—' }}</td>
                    <td>
                        <form method="POST" action="{{ route('admin.visit-requests.update', $visit) }}" class="d-flex gap-1">
                            @csrf @method('PUT')
                            <select name="status" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                                @foreach($statuses as $s)
                                    <option value="{{ $s }}" @selected($visit->status === $s)>{{ ucfirst(str_replace('_', ' ', $s)) }}</option>
                                @endforeach
                            </select>
                        </form>
                    </td>
                    <td class="text-muted small">{{ $visit->created_at->format('d M Y') }}</td>
                    <td>
                        <button class="btn btn-sm btn-outline-secondary" type="button"
                                data-bs-toggle="collapse" data-bs-target="#notes-{{ $visit->id }}">Notes</button>
                    </td>
                </tr>
                <tr class="collapse" id="notes-{{ $visit->id }}">
                    <td colspan="8" class="bg-light">
                        <form method="POST" action="{{ route('admin.visit-requests.update', $visit) }}" class="d-flex gap-2 p-2">
                            @csrf @method('PUT')
                            <input type="hidden" name="status" value="{{ $visit->status }}">
                            <input type="text" name="admin_notes" class="form-control form-control-sm" value="{{ $visit->admin_notes }}" placeholder="Internal notes…">
                            <button class="btn btn-sm btn-primary">Save</button>
                        </form>
                        @if($visit->message)<div class="small text-muted px-2 pb-2">Visitor message: {{ $visit->message }}</div>@endif
                    </td>
                </tr>
                @empty
                <x-table-empty :colspan="8">
                    No visit requests yet.
                </x-table-empty>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $visits->links() }}</div>
@endsection
