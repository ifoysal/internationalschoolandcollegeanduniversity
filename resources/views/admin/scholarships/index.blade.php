@extends('layouts.app')

@section('title', 'Scholarships & discounts — '.config('app.name'))

@section('content')
<x-page-header>
    <x-slot name="heading">
        <h1 class="h4 mb-0">Scholarships &amp; discounts</h1>
    </x-slot>
</x-page-header>

@if (session('status'))
    <div class="alert alert-success py-2">{{ session('status') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
@endif

@php $canManage = auth()->user()->hasPermission('fees.manage'); @endphp

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card erp-card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="h6 mb-0">Scholarships</h2>
                @if($canManage)
                    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#new-scholarship">New</button>
                @endif
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Name</th><th>Campus</th><th>Criteria</th><th>Benefit</th><th>Fee type</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        @forelse ($scholarships as $s)
                            <tr>
                                <td class="fw-semibold">{{ $s->name_en }}</td>
                                <td>{{ $s->campus?->name_en ?? 'All' }}</td>
                                <td>{{ ucfirst(str_replace('_', ' ', $s->criteria)) }}</td>
                                <td>
                                    @if($s->percent_bp){{ rtrim(rtrim(number_format($s->percent_bp / 100, 2), '0'), '.') }}%@endif
                                    @if($s->amount_poisha){{ \App\Support\Money::format($s->amount_poisha, 0) }}@endif
                                </td>
                                <td>{{ $s->feeType?->code ?? '—' }}</td>
                                <td><span class="badge {{ $s->status === 'active' ? 'bg-success' : 'bg-secondary' }}">{{ ucfirst($s->status) }}</span></td>
                                <td class="text-end">
                                    @if($canManage)
                                        <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#edit-scholarship-{{ $s->id }}">Edit</button>
                                        <form method="POST" action="{{ route('admin.scholarships.destroy', $s) }}" class="d-inline" onsubmit="return confirm('Delete scholarship?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger">Delete</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <x-table-empty :colspan="7">
                                No scholarships.
                            </x-table-empty>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($scholarships->hasPages())
                <div class="card-body border-top">{{ $scholarships->links() }}</div>
            @endif
        </div>

        <div class="card erp-card">
            <div class="card-header"><h2 class="h6 mb-0">Applications pending review</h2></div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Student</th><th>Scholarship</th><th>Campus</th><th></th></tr></thead>
                    <tbody>
                        @forelse ($applications as $app)
                            <tr>
                                <td>{{ $app->student?->profile?->name_en ?? '—' }}</td>
                                <td>{{ $app->scholarship?->name_en }}</td>
                                <td>{{ $app->scholarship?->campus?->name_en ?? 'All' }}</td>
                                <td class="text-end">
                                    @if($canManage)
                                        <form method="POST" action="{{ route('admin.scholarship-applications.decide', $app) }}" class="d-inline">
                                            @csrf
                                            <input type="hidden" name="decision" value="approved">
                                            <button class="btn btn-sm btn-outline-success">Approve</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.scholarship-applications.decide', $app) }}" class="d-inline" onsubmit="return confirm('Reject?')">
                                            @csrf
                                            <input type="hidden" name="decision" value="rejected">
                                            <button class="btn btn-sm btn-outline-danger">Reject</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <x-table-empty :colspan="4">
                                No pending applications.
                            </x-table-empty>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        @if($canManage)
            <div class="card erp-card mb-3">
                <div class="card-header"><h2 class="h6 mb-0">Record application / direct award</h2></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.scholarship-applications.store') }}" class="mb-3">
                        @csrf
                        <div class="mb-2">
                            <select name="scholarship_id" class="form-select" required>
                                <option value="">Scholarship *</option>
                                @foreach ($scholarships as $s)
                                    <option value="{{ $s->id }}">{{ $s->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-2">
                            <select name="student_id" class="form-select" required>
                                <option value="">Student *</option>
                                @foreach ($enrollments as $e)
                                    <option value="{{ $e->student_id }}">{{ $e->student?->profile?->name_en ?? '—' }} ({{ $e->student?->student_no }})</option>
                                @endforeach
                            </select>
                        </div>
                        <button class="btn btn-sm btn-outline-primary">Record application</button>
                    </form>
                    <hr>
                    <form method="POST" action="{{ route('admin.student-scholarships.store') }}">
                        @csrf
                        <div class="mb-2">
                            <select name="enrollment_id" class="form-select" required>
                                <option value="">Enrollment *</option>
                                @foreach ($enrollments as $e)
                                    <option value="{{ $e->id }}">{{ $e->student?->profile?->name_en ?? '—' }} — {{ $e->campus?->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-2">
                            <select name="scholarship_id" class="form-select" required>
                                <option value="">Scholarship *</option>
                                @foreach ($scholarships as $s)
                                    <option value="{{ $s->id }}">{{ $s->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6"><input type="date" name="effective_from" class="form-control" value="{{ now()->toDateString() }}" required></div>
                            <div class="col-6"><input type="date" name="effective_to" class="form-control"></div>
                        </div>
                        <button class="btn btn-sm btn-primary">Grant award</button>
                    </form>
                </div>
            </div>

            <div class="card erp-card mb-3">
                <div class="card-header"><h2 class="h6 mb-0">Discount rules</h2></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.discount-rules.store') }}" class="row g-2 align-items-end mb-3">
                        @csrf
                        <div class="col-12"><input type="text" name="name_en" class="form-control" placeholder="Rule name *" required maxlength="160"></div>
                        <div class="col-4"><input type="number" step="0.01" name="percent" class="form-control" placeholder="%"></div>
                        <div class="col-4"><input type="number" step="0.01" name="amount" class="form-control" placeholder="৳ amount"></div>
                        <div class="col-4"><input type="text" name="criteria" class="form-control" placeholder="Criteria"></div>
                        <div class="col-auto"><button class="btn btn-sm btn-outline-primary">Add</button></div>
                    </form>
                    <ul class="list-group list-group-flush">
                        @forelse ($rules as $rule)
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <span>{{ $rule->name_en }}
                                    @if($rule->percent_bp)<span class="badge bg-info text-dark">{{ $rule->percent_bp / 100 }}%</span>@endif
                                    @if($rule->amount_poisha)<span class="badge bg-secondary">{{ \App\Support\Money::format($rule->amount_poisha, 0) }}</span>@endif
                                </span>
                                <form method="POST" action="{{ route('admin.discount-rules.destroy', $rule) }}" onsubmit="return confirm('Remove rule?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">×</button>
                                </form>
                            </li>
                        @empty
                            <li class="list-group-item px-0 text-muted">No discount rules.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        @endif

        <div class="card erp-card">
            <div class="card-header"><h2 class="h6 mb-0">Recent awards</h2></div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Student</th><th>Scholarship</th><th>Benefit</th><th>From</th><th></th></tr></thead>
                    <tbody>
                        @forelse ($awards as $award)
                            <tr>
                                <td>{{ $award->enrollment?->student?->profile?->name_en ?? '—' }}</td>
                                <td>{{ $award->scholarship?->name_en }}</td>
                                <td>
                                    @if($award->percent_bp){{ $award->percent_bp / 100 }}%@endif
                                    @if($award->amount_poisha){{ \App\Support\Money::format($award->amount_poisha, 0) }}@endif
                                </td>
                                <td>{{ $award->effective_from->toDateString() }}</td>
                                <td class="text-end">
                                    @if($canManage)
                                        <form method="POST" action="{{ route('admin.student-scholarships.destroy', $award) }}" onsubmit="return confirm('Remove award?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger">×</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <x-table-empty :colspan="5">
                                No awards yet.
                            </x-table-empty>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@if($canManage)
    <div class="modal fade" id="new-scholarship" tabindex="-1">
        <div class="modal-dialog">
            <form class="modal-content" method="POST" action="{{ route('admin.scholarships.store') }}">
                @csrf
                <div class="modal-header"><h5 class="modal-title">New scholarship</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    @include('admin.scholarships._fields')
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-primary">Create</button>
                </div>
            </form>
        </div>
    </div>

    @foreach ($scholarships as $s)
        <div class="modal fade" id="edit-scholarship-{{ $s->id }}" tabindex="-1">
            <div class="modal-dialog">
                <form class="modal-content" method="POST" action="{{ route('admin.scholarships.update', $s) }}">
                    @csrf @method('PUT')
                    <div class="modal-header"><h5 class="modal-title">Edit {{ $s->name_en }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        @include('admin.scholarships._fields', ['scholarship' => $s])
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button class="btn btn-primary">Save</button>
                    </div>
                </form>
            </div>
        </div>
    @endforeach
@endif
@endsection
