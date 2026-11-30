@extends('layouts.app')

@section('title', 'Leave application — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Leave application</h1>
    <a href="{{ route('admin.leave-applications.index') }}" class="btn btn-outline-secondary">Back</a>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card erp-card">
            <div class="card-body">
                <h2 class="h6 text-muted mb-3">Details</h2>
                <dl class="row mb-0">
                    <dt class="col-5">Applicant</dt><dd class="col-7">{{ $application->applicant?->profile?->full_name_en ?? $application->applicant?->email ?? '—' }}</dd>
                    <dt class="col-5">Employee</dt><dd class="col-7">{{ $application->employee?->user?->profile?->full_name_en ?? $application->employee?->employee_no ?? '—' }}@if($application->employee?->campus) ({{ $application->employee->campus->name_en }})@endif</dd>
                    <dt class="col-5">Type</dt><dd class="col-7">{{ $application->leaveType?->name_en }}</dd>
                    <dt class="col-5">From</dt><dd class="col-7">{{ $application->from_date->toDateString() }}</dd>
                    <dt class="col-5">To</dt><dd class="col-7">{{ $application->to_date->toDateString() }}</dd>
                    <dt class="col-5">Status</dt><dd class="col-7"><span class="badge {{ ['pending' => 'bg-warning text-dark', 'approved' => 'bg-success', 'rejected' => 'bg-danger', 'cancelled' => 'bg-secondary'][$application->status] ?? 'bg-secondary' }}">{{ ucfirst($application->status) }}</span></dd>
                    <dt class="col-5">Reason</dt><dd class="col-7">{{ $application->reason ?? '—' }}</dd>
                </dl>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card erp-card">
            <div class="card-body">
                <h2 class="h6 text-muted mb-3">Approvals</h2>
                @if($application->approvals->isEmpty())
                    <p class="text-muted mb-0">No decisions yet.</p>
                @else
                    <ul class="list-group list-group-flush">
                        @foreach ($application->approvals as $approval)
                            <li class="list-group-item px-0">
                                <span class="badge {{ $approval->decision === 'approved' ? 'bg-success' : 'bg-danger' }}">{{ ucfirst($approval->decision) }}</span>
                                {{ $approval->approver?->email ?? 'system' }} — {{ $approval->created_at->diffForHumans() }}
                                @if($approval->note) <div class="small text-muted">{{ $approval->note }}</div> @endif
                            </li>
                        @endforeach
                    </ul>
                @endif

                @if($canApprove && $application->status === 'pending')
                    <hr>
                    <form method="POST" action="{{ route('admin.leave-applications.decide', $application) }}" class="row g-2">
                        @csrf
                        <div class="col-md-4">
                            <select class="form-select" name="decision" required>
                                <option value="approved">Approve</option>
                                <option value="rejected">Reject</option>
                            </select>
                        </div>
                        <div class="col-md-8">
                            <input type="text" class="form-control" name="note" placeholder="Note (optional)">
                        </div>
                        <div class="col-12"><button class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Submit decision</button></div>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
