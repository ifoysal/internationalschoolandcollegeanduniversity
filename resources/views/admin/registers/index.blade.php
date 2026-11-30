@extends('layouts.app')

@section('title', 'Cash & bank registers — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Cash &amp; bank registers</h1>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.reports.cashbook') }}" class="btn btn-outline-secondary btn-sm">Cashbook</a>
        <a href="{{ route('admin.accounts.index') }}" class="btn btn-outline-secondary btn-sm">Accounts</a>
    </div>
</div>

@if (session('status'))
    <div class="alert alert-success py-2">{{ session('status') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
@endif

@php $canManage = auth()->user()->hasPermission('accounts.manage'); @endphp

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card erp-card mb-3">
            <div class="card-header"><h2 class="h6 mb-0">Cash accounts</h2></div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Name</th><th>Campus</th><th>Ledger account</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse ($cashAccounts as $c)
                            <tr>
                                <td>{{ $c->name }}</td>
                                <td>{{ $c->campus?->name_en }}</td>
                                <td><code>{{ $c->account?->code }}</code> {{ $c->account?->name_en }}</td>
                                <td><span class="badge {{ $c->status === 'active' ? 'bg-success' : 'bg-secondary' }}">{{ $c->status }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-3">No cash accounts.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card erp-card">
            <div class="card-header"><h2 class="h6 mb-0">Bank accounts</h2></div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Bank</th><th>Account no</th><th>Campus</th><th>Ledger account</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        @forelse ($bankAccounts as $b)
                            <tr>
                                <td>{{ $b->bank_name }} @if($b->branch)<span class="text-muted small">({{ $b->branch }})</span>@endif</td>
                                <td><code>{{ $b->account_no ?? '—' }}</code></td>
                                <td>{{ $b->campus?->name_en }}</td>
                                <td><code>{{ $b->account?->code }}</code></td>
                                <td><span class="badge {{ $b->status === 'active' ? 'bg-success' : 'bg-secondary' }}">{{ $b->status }}</span></td>
                                <td class="text-end"><a href="{{ route('admin.registers.bank.show', $b) }}" class="btn btn-sm btn-outline-primary">Register</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-3">No bank accounts.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        @if($canManage)
            <div class="card erp-card mb-3">
                <div class="card-header"><h2 class="h6 mb-0">New cash account</h2></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.registers.cash.store') }}">
                        @csrf
                        <div class="mb-2">
                            <select name="campus_id" class="form-select" required>
                                <option value="">Campus *</option>
                                @foreach ($campuses as $c)
                                    <option value="{{ $c->id }}">{{ $c->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-2"><input type="text" name="name" class="form-control" placeholder="Name (e.g. Main cash counter) *" required maxlength="120"></div>
                        <div class="mb-3">
                            <select name="account_id" class="form-select" required>
                                <option value="">Ledger account *</option>
                                @foreach ($ledgerAccounts as $a)
                                    <option value="{{ $a->id }}">{{ $a->code }} — {{ $a->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button class="btn btn-sm btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Create</button>
                    </form>
                </div>
            </div>

            <div class="card erp-card">
                <div class="card-header"><h2 class="h6 mb-0">New bank account</h2></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.registers.banks.store') }}">
                        @csrf
                        <div class="mb-2">
                            <select name="campus_id" class="form-select" required>
                                <option value="">Campus *</option>
                                @foreach ($campuses as $c)
                                    <option value="{{ $c->id }}">{{ $c->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-2"><input type="text" name="bank_name" class="form-control" placeholder="Bank name *" required maxlength="120"></div>
                        <div class="row g-2 mb-2">
                            <div class="col-6"><input type="text" name="account_no" class="form-control" placeholder="Account no"></div>
                            <div class="col-6"><input type="text" name="branch" class="form-control" placeholder="Branch"></div>
                        </div>
                        <div class="mb-3">
                            <select name="account_id" class="form-select" required>
                                <option value="">Ledger account *</option>
                                @foreach ($ledgerAccounts as $a)
                                    <option value="{{ $a->id }}">{{ $a->code }} — {{ $a->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button class="btn btn-sm btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Create</button>
                    </form>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
