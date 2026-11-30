@extends('layouts.app')

@section('title', 'Book Issues — '.config('app.name'))

@section('content')
@php $canCirculate = auth()->user()->hasPermission('library.circulate'); @endphp
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Library — Book Issues</h1>
    @if($canCirculate)
        <a href="{{ route('admin.book-issues.create') }}" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Issue book</a>
    @endif
</div>

<div class="card erp-card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small mb-1">Search (accession / membership no.)</label>
                <input type="text" class="form-control form-control-sm" name="q" value="{{ request('q') }}">
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1">Status</label>
                <select class="form-select form-select-sm" name="status">
                    <option value="">All</option>
                    @foreach (['issued' => 'Issued', 'returned' => 'Returned'] as $v => $l)
                        <option value="{{ $v }}" @selected(request('status') === $v)>{{ $l }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2"><button class="btn btn-sm btn-outline-secondary w-100">Filter</button></div>
        </form>
    </div>
</div>

<div class="card erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>Book</th><th>Copy</th><th>Member</th><th>Issued</th><th>Due</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
                @forelse ($issues as $issue)
                    <tr>
                        <td class="fw-semibold">{{ $issue->copy?->book?->title_en }}</td>
                        <td class="small">{{ $issue->copy?->accession_no }}@if($issue->copy?->barcode) <span class="text-muted">({{ $issue->copy->barcode }})</span>@endif</td>
                        <td>{{ $issue->membership?->displayName() }}<div class="small text-muted">{{ $issue->membership?->membership_no }}</div></td>
                        <td>{{ $issue->issued_at?->format('d M Y') }}</td>
                        <td>
                            {{ $issue->due_at?->format('d M Y') }}
                            @if ($issue->isOverdue())<span class="badge bg-danger ms-1">overdue</span>@endif
                        </td>
                        <td><span class="badge bg-{{ $issue->status === 'issued' ? 'info' : 'success' }}">{{ $issue->status }}</span></td>
                        <td class="text-end">
                            @if ($canCirculate && $issue->status === 'issued')
                                <button class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#returnModal{{ $issue->id }}">Return</button>
                            @endif
                        </td>
                    </tr>
                    @if ($canCirculate && $issue->status === 'issued')
                    <div class="modal fade" id="returnModal{{ $issue->id }}" tabindex="-1">
                        <div class="modal-dialog">
                            <form method="POST" action="{{ route('admin.book-issues.return', $issue) }}" class="modal-content">
                                @csrf
                                <div class="modal-header"><h5 class="modal-title">Return — {{ $issue->copy?->book?->title_en }}</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                <div class="modal-body">
                                    <div class="mb-2">
                                        <label class="form-label">Condition on return</label>
                                        <select class="form-select" name="condition_on_return">
                                            <option value="">— Same as before —</option>
                                            @foreach (['new' => 'New', 'good' => 'Good', 'fair' => 'Fair', 'poor' => 'Poor', 'damaged' => 'Damaged'] as $v => $l)
                                                <option value="{{ $v }}">{{ $l }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="form-label">Notes</label>
                                        <textarea class="form-control" name="notes" rows="2"></textarea>
                                    </div>
                                    @if ($issue->isOverdue())
                                        <div class="alert alert-warning py-2 mt-2 mb-0 small">This book is overdue — a fine will be calculated automatically.</div>
                                    @endif
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-success">Mark returned</button>
                                </div>
                            </form>
                        </div>
                    </div>
                    @endif
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No issues found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($issues->hasPages())
        <div class="card-body border-top">{{ $issues->links() }}</div>
    @endif
</div>
@endsection
