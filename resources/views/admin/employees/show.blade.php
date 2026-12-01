@extends('layouts.app')

@section('title', 'Employee — '.config('app.name'))

@section('content')
<x-page-header>
    <x-slot name="heading">
        <h1 class="h4 mb-0">Employee {{ $employee->employee_no }}</h1>
    </x-slot>
    <a href="{{ route('admin.employees.index') }}" class="btn btn-outline-secondary">Back</a>
</x-page-header>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card erp-card">
            <div class="card-body">
                <h2 class="h6 text-muted mb-3">Details</h2>
                <dl class="row mb-0">
                    <dt class="col-5">Name</dt><dd class="col-7">{{ $employee->user?->profile?->full_name_en ?? '—' }}</dd>
                    <dt class="col-5">Campus</dt><dd class="col-7">{{ $employee->campus?->name_en }}</dd>
                    <dt class="col-5">Department</dt><dd class="col-7">{{ $employee->department?->name_en ?? '—' }}</dd>
                    <dt class="col-5">Designation</dt><dd class="col-7">{{ $employee->designation?->name_en ?? '—' }}</dd>
                    <dt class="col-5">Joined</dt><dd class="col-7">{{ $employee->joined_on?->toDateString() ?? '—' }}</dd>
                    <dt class="col-5">Status</dt><dd class="col-7"><span class="badge {{ $employee->status === 'active' ? 'bg-success' : 'bg-secondary' }}">{{ $employee->status }}</span></dd>
                </dl>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card erp-card">
            <div class="card-body">
                <h2 class="h6 text-muted mb-3">Teaching assignments</h2>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Year</th><th>Class</th><th>Section</th><th>Subject</th><th>Role</th><th>Status</th></tr></thead>
                        <tbody>
                            @forelse ($employee->assignments as $a)
                                <tr>
                                    <td>{{ $a->academicYear?->name }}</td>
                                    <td>{{ $a->class?->name_en }}</td>
                                    <td>{{ $a->section?->name ?? '—' }}</td>
                                    <td>{{ $a->subject?->name_en }}</td>
                                    <td>{{ str_replace('_', ' ', $a->role) }}</td>
                                    <td><span class="badge {{ $a->status === 'active' ? 'bg-success' : 'bg-secondary' }}">{{ $a->status }}</span></td>
                                </tr>
                            @empty
                                <x-table-empty :colspan="6">
                                    No assignments.
                                </x-table-empty>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

@php $canManageHr = auth()->user()->hasPermission('employees.manage') || auth()->user()->hasPermission('payroll.manage'); @endphp

<div class="row g-4 mt-1">
    <div class="col-lg-6">
        <div class="card erp-card mb-3">
            <div class="card-header d-flex justify-content-between">
                <h2 class="h6 mb-0">Contracts &amp; salary</h2>
                @if($canManageHr)
                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#new-contract">+ Contract</button>
                @endif
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Type</th><th>From</th><th>To</th><th>Structure</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse ($employee->contracts as $c)
                            <tr>
                                <td>{{ ucfirst(str_replace('_', ' ', $c->contract_type)) }}</td>
                                <td>{{ $c->starts_on->toDateString() }}</td>
                                <td>{{ $c->ends_on?->toDateString() ?? '—' }}</td>
                                <td>{{ $c->salaryStructure?->name_en ?? '—' }}</td>
                                <td><span class="badge {{ $c->status === 'active' ? 'bg-success' : 'bg-secondary' }}">{{ $c->status }}</span></td>
                            </tr>
                        @empty
                            <x-table-empty :colspan="5">
                                No contracts.
                            </x-table-empty>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card erp-card mb-3">
            <div class="card-header d-flex justify-content-between">
                <h2 class="h6 mb-0">Salary assignments</h2>
                @if($canManageHr)
                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#new-salary">+ Assign</button>
                @endif
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Structure</th><th>Basic</th><th>From</th><th>To</th><th></th></tr></thead>
                    <tbody>
                        @forelse ($employee->salaryAssignments as $sa)
                            <tr>
                                <td>{{ $sa->structure?->name_en }}</td>
                                <td>{{ \App\Support\Money::format($sa->base_poisha, 0) }}</td>
                                <td>{{ $sa->effective_from->toDateString() }}</td>
                                <td>{{ $sa->effective_to?->toDateString() ?? '—' }}</td>
                                <td class="text-end">
                                    @if($canManageHr)
                                        <form method="POST" action="{{ route('admin.employee-salary-assignments.destroy', $sa) }}" onsubmit="return confirm('Remove?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger">×</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <x-table-empty :colspan="5">
                                No salary assignments — payroll will skip this employee.
                            </x-table-empty>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card erp-card mb-3">
            <div class="card-header d-flex justify-content-between">
                <h2 class="h6 mb-0">Documents</h2>
                @if($canManageHr)
                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#new-doc">+ Add</button>
                @endif
            </div>
            <ul class="list-group list-group-flush">
                @forelse ($employee->documents as $doc)
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span>
                            @if($doc->file)
                                <a href="{{ route('admin.employee-documents.download', $doc) }}">{{ $doc->title ?? $doc->doc_type }}</a>
                            @else
                                {{ $doc->title ?? $doc->doc_type }}
                            @endif
                            <span class="text-muted small">({{ $doc->doc_type }})</span>
                        </span>
                        <span class="text-muted small">{{ $doc->expires_on?->toDateString() ?? '—' }}</span>
                    </li>
                @empty
                    <li class="list-group-item px-0 text-muted">No documents.</li>
                @endforelse
            </ul>
        </div>

        <div class="card erp-card mb-3">
            <div class="card-header d-flex justify-content-between">
                <h2 class="h6 mb-0">Exit clearances</h2>
                @if($canManageHr)
                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#new-clearance">+ Add item</button>
                @endif
            </div>
            <ul class="list-group list-group-flush">
                @forelse ($employee->clearances as $cl)
                    <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <span>{{ $cl->item }}
                            <span class="badge {{ ['pending' => 'bg-warning text-dark', 'cleared' => 'bg-success', 'blocked' => 'bg-danger'][$cl->status] ?? 'bg-secondary' }} ms-1">{{ $cl->status }}</span>
                        </span>
                        @if($canManageHr && $cl->status === 'pending')
                            <span>
                                <form method="POST" action="{{ route('admin.employee-clearances.decide', $cl) }}" class="d-inline">
                                    @csrf
                                    <input type="hidden" name="status" value="cleared">
                                    <button class="btn btn-sm btn-outline-success">Clear</button>
                                </form>
                                <form method="POST" action="{{ route('admin.employee-clearances.decide', $cl) }}" class="d-inline">
                                    @csrf
                                    <input type="hidden" name="status" value="blocked">
                                    <button class="btn btn-sm btn-outline-danger">Block</button>
                                </form>
                            </span>
                        @endif
                    </li>
                @empty
                    <li class="list-group-item px-0 text-muted">No clearance items.</li>
                @endforelse
            </ul>
        </div>

        <div class="card erp-card">
            <div class="card-header"><h2 class="h6 mb-0">Leave balances</h2></div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Type</th><th>Year</th><th>Entitled</th><th>Used</th><th>Carried</th></tr></thead>
                    <tbody>
                        @forelse ($employee->leaveBalances as $lb)
                            <tr>
                                <td>{{ $lb->leaveType?->name_en }}</td>
                                <td>{{ $lb->academic_year_id ?? '—' }}</td>
                                <td>{{ $lb->entitled_days }}</td>
                                <td>{{ $lb->used_days }}</td>
                                <td>{{ $lb->carried_over }}</td>
                            </tr>
                        @empty
                            <x-table-empty :colspan="5">
                                No balances set.
                            </x-table-empty>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($canManageHr)
                <div class="card-body border-top">
                    <form method="POST" action="{{ route('admin.employees.leave-balances.store', $employee) }}" class="row g-2 align-items-end">
                        @csrf
                        <div class="col-4">
                            <label class="form-label mb-1">Type</label>
                            <select name="leave_type_id" class="form-select form-select-sm" required>
                                @foreach ($leaveTypes as $lt)
                                    <option value="{{ $lt->id }}">{{ $lt->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-3"><input type="number" step="0.5" name="entitled_days" class="form-control form-control-sm" placeholder="Days" required></div>
                        <div class="col-3"><input type="number" step="0.5" name="carried_over" class="form-control form-control-sm" placeholder="Carry-over"></div>
                        <div class="col-2">
                            <select name="academic_year_id" class="form-select form-select-sm">
                                <option value="">Year</option>
                                @foreach ($academicYears as $y)
                                    <option value="{{ $y->id }}">{{ $y->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12"><button class="btn btn-sm btn-outline-primary">Save balance</button></div>
                    </form>
                </div>
            @endif
        </div>
    </div>
</div>

@if($canManageHr)
    <div class="modal fade" id="new-contract" tabindex="-1"><div class="modal-dialog">
        <form class="modal-content" method="POST" action="{{ route('admin.employees.contracts.store', $employee) }}">
            @csrf
            <div class="modal-header"><h5 class="modal-title">New contract</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-2">
                <div class="col-6"><label class="form-label">Type</label>
                    <select name="contract_type" class="form-select">
                        @foreach (['permanent' => 'Permanent', 'contract' => 'Contract', 'part_time' => 'Part-time', 'probation' => 'Probation'] as $v => $l)
                            <option value="{{ $v }}">{{ $l }}</option>
                        @endforeach
                    </select></div>
                <div class="col-6"><label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="active">Active</option><option value="expired">Expired</option><option value="terminated">Terminated</option>
                    </select></div>
                <div class="col-6"><label class="form-label">Starts</label><input type="date" name="starts_on" class="form-control" required></div>
                <div class="col-6"><label class="form-label">Ends</label><input type="date" name="ends_on" class="form-control"></div>
                <div class="col-12"><label class="form-label">Salary structure</label>
                    <select name="salary_structure_id" class="form-select">
                        <option value="">—</option>
                        @foreach ($salaryStructures as $ss)
                            <option value="{{ $ss->id }}">{{ $ss->code }} — {{ $ss->name_en }}</option>
                        @endforeach
                    </select></div>
            </div>
            <div class="modal-footer"><button class="btn btn-primary">Save</button></div>
        </form>
    </div></div>

    <div class="modal fade" id="new-salary" tabindex="-1"><div class="modal-dialog">
        <form class="modal-content" method="POST" action="{{ route('admin.employees.salary-assignments.store', $employee) }}">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Salary assignment</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-2">
                <div class="col-12"><label class="form-label">Structure *</label>
                    <select name="structure_id" class="form-select" required>
                        @foreach ($salaryStructures as $ss)
                            <option value="{{ $ss->id }}">{{ $ss->code }} — {{ $ss->name_en }}</option>
                        @endforeach
                    </select></div>
                <div class="col-6"><label class="form-label">Basic (৳) *</label><input type="number" step="0.01" min="0" name="base" class="form-control" required></div>
                <div class="col-6"><label class="form-label">From *</label><input type="date" name="effective_from" class="form-control" value="{{ now()->toDateString() }}" required></div>
                <div class="col-12"><label class="form-label">To</label><input type="date" name="effective_to" class="form-control"></div>
            </div>
            <div class="modal-footer"><button class="btn btn-primary">Assign</button></div>
        </form>
    </div></div>

    <div class="modal fade" id="new-doc" tabindex="-1"><div class="modal-dialog">
        <form class="modal-content" method="POST" action="{{ route('admin.employees.documents.store', $employee) }}">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Add document</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-2">
                <div class="col-6"><label class="form-label">Type *</label><input type="text" name="doc_type" class="form-control" placeholder="NID, contract, certificate…" required maxlength="60"></div>
                <div class="col-6"><label class="form-label">Title</label><input type="text" name="title" class="form-control" maxlength="160"></div>
                <div class="col-12"><label class="form-label">Expires</label><input type="date" name="expires_on" class="form-control"></div>
            </div>
            <div class="modal-footer"><button class="btn btn-primary">Save</button></div>
        </form>
    </div></div>

    <div class="modal fade" id="new-clearance" tabindex="-1"><div class="modal-dialog">
        <form class="modal-content" method="POST" action="{{ route('admin.employees.clearances.store', $employee) }}">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Clearance item</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <label class="form-label">Item *</label><input type="text" name="item" class="form-control" placeholder="Library books, ID card, dues…" required maxlength="80">
                <label class="form-label mt-2">Note</label><input type="text" name="note" class="form-control" maxlength="500">
            </div>
            <div class="modal-footer"><button class="btn btn-primary">Add</button></div>
        </form>
    </div></div>
@endif
@endsection
