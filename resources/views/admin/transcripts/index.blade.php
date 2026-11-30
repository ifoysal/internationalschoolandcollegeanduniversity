@extends('layouts.app')

@section('title', 'Transcripts — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Transcripts</h1>
</div>

@if (session('status'))
    <div class="alert alert-success py-2">{{ session('status') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
@endif

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card erp-card">
            <div class="card-header"><h2 class="h6 mb-0">Issue transcript</h2></div>
            <div class="card-body">
                @if(auth()->user()->hasPermission('results.approve'))
                    <form method="POST" action="{{ route('admin.transcripts.issue') }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">Enrollment ID</label>
                            <input type="text" name="enrollment_id" class="form-control" required placeholder="Student enrollment ULID">
                            <div class="form-text">Find the enrollment ID on the student record.</div>
                        </div>
                        <button class="btn btn-primary w-100" style="background:var(--erp-teal);border-color:var(--erp-teal)">Issue transcript</button>
                    </form>
                @else
                    <p class="text-muted mb-0">You do not have permission to issue transcripts.</p>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card erp-card">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr><th>Document no.</th><th>Student</th><th>Program</th><th>Issued</th><th>By</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($records as $r)
                            <tr>
                                <td><code>{{ $r->document_no }}</code></td>
                                <td>{{ $r->enrollment?->student?->profile?->name_en ?? '—' }}</td>
                                <td>{{ $r->enrollment?->program?->name_en ?? '—' }}</td>
                                <td>{{ $r->issued_at?->format('Y-m-d H:i') }}</td>
                                <td>{{ $r->issuedBy?->profile?->full_name_en ?? $r->issuedBy?->email ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">No transcripts issued.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($records->hasPages())
                <div class="card-body border-top">{{ $records->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
