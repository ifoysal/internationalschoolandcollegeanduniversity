@extends('layouts.app')

@section('title', 'Book Reservations — '.config('app.name'))

@section('content')
@php $canCirculate = auth()->user()->hasPermission('library.circulate'); @endphp
<div class="row">
    <div class="col-lg-8">
        <h1 class="h4 mb-4">Library — Reservations</h1>
        <div class="card erp-card">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr><th>Book</th><th>Member</th><th>Copy</th><th>Requested</th><th>Expires</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                        @forelse ($reservations as $r)
                            <tr>
                                <td class="fw-semibold">{{ $r->book?->title_en }}</td>
                                <td>{{ $r->membership?->displayName() }}<div class="small text-muted">{{ $r->membership?->membership_no }}</div></td>
                                <td class="small">{{ $r->copy?->accession_no ?? '—' }}</td>
                                <td>{{ $r->requested_at?->format('d M Y') }}</td>
                                <td>{{ $r->expires_at?->format('d M Y') ?? '—' }}</td>
                                <td><span class="badge bg-{{ $r->status === 'pending' ? 'warning' : ($r->status === 'issued' ? 'info' : 'secondary') }}">{{ $r->status }}</span></td>
                                <td class="text-end">
                                    @if ($canCirculate && in_array($r->status, ['pending', 'ready']))
                                        <form method="POST" action="{{ route('admin.book-reservations.cancel', $r) }}" class="d-inline" onsubmit="return confirm('Cancel this reservation?')">
                                            @csrf
                                            <button class="btn btn-sm btn-outline-danger">Cancel</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">No reservations found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($reservations->hasPages())
                <div class="card-body border-top">{{ $reservations->links() }}</div>
            @endif
        </div>
    </div>

    @if ($canCirculate)
    <div class="col-lg-4">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h2 class="h6 mb-3">New reservation</h2>
                <form method="POST" action="{{ route('admin.book-reservations.store') }}">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label">Book *</label>
                        <select class="form-select" name="book_id" required>
                            <option value="">— Select book —</option>
                            @foreach ($books as $book)
                                <option value="{{ $book->id }}">{{ $book->title_en }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Member *</label>
                        <select class="form-select" name="library_membership_id" required>
                            <option value="">— Select member —</option>
                            @foreach ($memberships as $m)
                                <option value="{{ $m->id }}">{{ $m->displayName() }} — {{ $m->membership_no }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Expires at</label>
                        <input type="datetime-local" class="form-control" name="expires_at">
                    </div>
                    <button class="btn btn-primary btn-sm" style="background:var(--erp-teal);border-color:var(--erp-teal)">Reserve</button>
                </form>
            </div>
        </div>
    </div>
    @endif
</div>
@endsection
