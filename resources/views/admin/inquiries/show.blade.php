@extends('layouts.app')

@section('title', 'Inquiry — '.$inquiry->name.' — '.config('app.name'))

@section('content')
<x-page-header>
    <x-slot name="heading">
        <h1 class="h4 mb-0">Inquiry: {{ $inquiry->name }}</h1>
    </x-slot>
    <a href="{{ route('admin.inquiries.index') }}" class="btn btn-outline-secondary btn-sm">Back</a>
</x-page-header>

@if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card erp-card mb-4">
            <div class="card-header"><h2 class="h6 mb-0">Details</h2></div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-4">Phone</dt><dd class="col-sm-8">{{ $inquiry->phone }}</dd>
                    <dt class="col-sm-4">Email</dt><dd class="col-sm-8">{{ $inquiry->email ?? '—' }}</dd>
                    <dt class="col-sm-4">Guardian</dt><dd class="col-sm-8">{{ $inquiry->guardian_name ?? '—' }}</dd>
                    <dt class="col-sm-4">Program</dt><dd class="col-sm-8">{{ $inquiry->program?->name_en ?? '—' }}</dd>
                    <dt class="col-sm-4">Campus</dt><dd class="col-sm-8">{{ $inquiry->campus?->name_en ?? '—' }}</dd>
                    <dt class="col-sm-4">Level</dt><dd class="col-sm-8">{{ $inquiry->educationLevel?->name_en ?? '—' }}</dd>
                    <dt class="col-sm-4">Source</dt><dd class="col-sm-8">{{ $inquiry->source }}</dd>
                    <dt class="col-sm-4">Received</dt><dd class="col-sm-8">{{ $inquiry->created_at->format('d M Y H:i') }}</dd>
                    <dt class="col-sm-4">Message</dt><dd class="col-sm-8">{{ $inquiry->message ?? '—' }}</dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card erp-card mb-4">
            <div class="card-header"><h2 class="h6 mb-0">Manage</h2></div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.inquiries.update', $inquiry) }}">
                    @csrf @method('PUT')
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select mb-3">
                        @foreach($statuses as $s)
                            <option value="{{ $s }}" @selected($inquiry->status === $s)>{{ ucfirst(str_replace('_', ' ', $s)) }}</option>
                        @endforeach
                    </select>
                    <label class="form-label">Internal notes</label>
                    <textarea name="admin_notes" class="form-control mb-3" rows="5">{{ $inquiry->admin_notes }}</textarea>
                    <button class="btn btn-primary">Save</button>
                </form>
            </div>
        </div>

        @if($inquiry->admission_application_id)
        <div class="card erp-card mb-4">
            <div class="card-header"><h2 class="h6 mb-0">Converted Application</h2></div>
            <div class="card-body">
                @if($application)
                    <p class="mb-2">Application <strong>{{ $application->reference }}</strong>
                        ({{ ucfirst(str_replace('_', ' ', $application->status)) }})
                        — {{ $application->session?->campus?->name_en ?? '' }}</p>
                    <a href="{{ route('admin.admission-applications.show', $application) }}" class="btn btn-outline-primary btn-sm">View Application</a>
                @else
                    <p class="text-muted mb-0">Linked application no longer exists.</p>
                @endif
            </div>
        </div>
        @elseif(auth()->user()->hasPermission('admissions.manage'))
        <div class="card erp-card mb-4">
            <div class="card-header"><h2 class="h6 mb-0">Convert to Application</h2></div>
            <div class="card-body">
                @if($openCirculars->isEmpty())
                    <p class="text-muted mb-0">No open admission circulars{{ $inquiry->campus_id ? ' for this campus' : '' }}.</p>
                @else
                    <form method="POST" action="{{ route('admin.inquiries.convert', $inquiry) }}"
                          onsubmit="return confirm('Create an admission application from this inquiry?')">
                        @csrf
                        <label class="form-label">Admission Circular</label>
                        <select name="circular_id" class="form-select mb-3" required>
                            <option value="">Select circular…</option>
                            @foreach($openCirculars as $c)
                                @php $preselect = $inquiry->program_id && $c->program_id === $inquiry->program_id; @endphp
                                <option value="{{ $c->id }}" @selected($preselect)>
                                    {{ $c->session?->name }} — {{ $c->program?->name_en ?? 'General' }}
                                    ({{ $c->session?->campus?->name_en ?? '' }})
                                </option>
                            @endforeach
                        </select>
                        <p class="small text-muted">Applicant: {{ $inquiry->name }} · Phone: {{ $inquiry->phone }}{{ $inquiry->guardian_name ? ' · Guardian: '.$inquiry->guardian_name : '' }}</p>
                        <button class="btn btn-warning btn-sm">Convert to Application</button>
                    </form>
                @endif
            </div>
        </div>
        @endif

        <div class="card erp-card">
            <div class="card-header"><h2 class="h6 mb-0">Assign</h2></div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.inquiries.assign', $inquiry) }}">
                    @csrf @method('PUT')
                    <select name="assigned_to" class="form-select mb-3">
                        <option value="">Unassigned</option>
                        @foreach($agents as $agent)
                            <option value="{{ $agent->id }}" @selected($inquiry->assigned_to === $agent->id)>{{ $agent->display_name ?? '—' }}</option>
                        @endforeach
                    </select>
                    <button class="btn btn-outline-primary">Assign</button>
                </form>
                @if($inquiry->assignee)
                    <div class="small text-muted mt-2">Assigned to {{ $inquiry->assignee?->display_name ?? '—' }}</div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
