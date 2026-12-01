@extends('layouts.app')

@section('title', 'Result corrections — '.config('app.name'))

@section('content')
<x-page-header>
    <x-slot name="heading">
        <div>
            <h1 class="h4 mb-0">Result corrections — {{ $exam->name }}</h1>
            <div class="text-muted small">{{ $session->name }}</div>
        </div>
    </x-slot>
    <a href="{{ route('admin.results.index', [$session, $exam]) }}" class="btn btn-outline-secondary">Back to results</a>
</x-page-header>

@if (session('status'))
    <div class="alert alert-success py-2">{{ session('status') }}</div>
@endif

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card erp-card">
            <div class="card-header"><h2 class="h6 mb-0">Request correction</h2></div>
            <div class="card-body">
                @if(auth()->user()->hasPermission('results.correct'))
                    <form method="POST" action="{{ route('admin.result-corrections.store', [$session, $exam]) }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">Student result</label>
                            <select name="student_exam_result_id" class="form-select" required>
                                <option value="">Select…</option>
                                @foreach ($results as $r)
                                    <option value="{{ $r->id }}">
                                        {{ $r->candidate?->enrollment?->student?->profile?->name_en ?? '—' }}
                                        — GPA {{ $r->gpa ?? '—' }}, {{ $r->result_status ?? '—' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label">New GPA</label>
                                <input type="number" step="0.01" min="0" max="4" name="gpa" class="form-control" placeholder="unchanged">
                            </div>
                            <div class="col-6">
                                <label class="form-label">New total marks</label>
                                <input type="number" step="0.01" min="0" name="total_marks" class="form-control" placeholder="unchanged">
                            </div>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label">New status</label>
                                <select name="result_status" class="form-select">
                                    <option value="">unchanged</option>
                                    @foreach (['pass', 'fail', 'absent', 'withheld'] as $s)
                                        <option value="{{ $s }}">{{ ucfirst($s) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label">New rank</label>
                                <input type="number" min="1" name="rank" class="form-control" placeholder="unchanged">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Reason</label>
                            <textarea name="reason" class="form-control" rows="3" required maxlength="2000"></textarea>
                        </div>
                        <button class="btn btn-warning w-100">Submit request</button>
                    </form>
                @else
                    <p class="text-muted mb-0">You do not have permission to request corrections.</p>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card erp-card">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr><th>Student</th><th>Old → New</th><th>Reason</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                        @forelse ($corrections as $c)
                            <tr>
                                <td>{{ $c->studentExamResult?->candidate?->enrollment?->student?->profile?->name_en ?? '—' }}</td>
                                <td>
                                    <code class="small">{{ json_encode($c->old_values) }}</code>
                                    <i class="bi">→</i>
                                    <code class="small">{{ json_encode($c->new_values) }}</code>
                                </td>
                                <td class="text-truncate" style="max-width:180px" title="{{ $c->reason }}">{{ $c->reason }}</td>
                                <td><span class="badge {{ ['pending' => 'bg-warning text-dark', 'approved' => 'bg-success', 'rejected' => 'bg-danger'][$c->status] ?? 'bg-secondary' }}">{{ ucfirst($c->status) }}</span></td>
                                <td class="text-end">
                                    @if($canApprove && $c->status === 'pending')
                                        <form method="POST" action="{{ route('admin.result-corrections.decide', $c) }}" class="d-inline">
                                            @csrf
                                            <input type="hidden" name="decision" value="approved">
                                            <button class="btn btn-sm btn-success">Approve</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.result-corrections.decide', $c) }}" class="d-inline" onsubmit="return confirm('Reject this correction?')">
                                            @csrf
                                            <input type="hidden" name="decision" value="rejected">
                                            <button class="btn btn-sm btn-outline-danger">Reject</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <x-table-empty :colspan="5">
                                No correction requests.
                            </x-table-empty>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($corrections->hasPages())
                <div class="card-body border-top">{{ $corrections->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
