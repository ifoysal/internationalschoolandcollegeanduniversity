@extends('layouts.app')

@section('title', 'Other income — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Other income</h1>
    <a href="{{ route('admin.expenses.index') }}" class="btn btn-outline-secondary btn-sm">Expenses</a>
</div>

@if (session('status'))
    <div class="alert alert-success py-2">{{ session('status') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
@endif

<div class="row g-3">
    <div class="col-lg-4">
        @if(auth()->user()->hasPermission('accounts.manage'))
            <div class="card erp-card">
                <div class="card-header"><h2 class="h6 mb-0">Record income</h2></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.income.store') }}">
                        @csrf
                        <div class="mb-2">
                            <select name="campus_id" class="form-select" required>
                                <option value="">Campus *</option>
                                @foreach ($campuses as $c)
                                    <option value="{{ $c->id }}">{{ $c->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-2">
                            <select name="account_id" class="form-select" required>
                                <option value="">Income account *</option>
                                @foreach ($accounts as $a)
                                    <option value="{{ $a->id }}">{{ $a->code }} — {{ $a->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6"><input type="date" name="income_date" class="form-control" value="{{ now()->toDateString() }}" required></div>
                            <div class="col-6"><input type="number" step="0.01" min="0.01" name="amount" class="form-control" placeholder="Amount (৳) *" required></div>
                        </div>
                        <div class="mb-2"><input type="text" name="source" class="form-control" placeholder="Source"></div>
                        <div class="mb-2"><input type="text" name="description" class="form-control" placeholder="Description"></div>
                        <div class="mb-3">
                            <select name="payment_method" class="form-select" required>
                                <option value="cash">Cash</option>
                                <option value="bank_transfer">Bank transfer</option>
                                <option value="bkash">bKash</option>
                                <option value="nagad">Nagad</option>
                            </select>
                        </div>
                        <button class="btn btn-sm btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Record &amp; post</button>
                    </form>
                </div>
            </div>
        @endif
    </div>

    <div class="col-lg-8">
        <div class="card erp-card">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>No</th><th>Date</th><th>Campus</th><th>Account</th><th>Source</th><th class="text-end">Amount</th></tr></thead>
                    <tbody>
                        @forelse ($records as $r)
                            <tr>
                                <td><code>{{ $r->income_no }}</code></td>
                                <td>{{ $r->income_date }}</td>
                                <td>{{ $r->campus?->name_en }}</td>
                                <td><code>{{ $r->account?->code }}</code> {{ $r->account?->name_en }}</td>
                                <td>{{ $r->source ?? '—' }}</td>
                                <td class="fw-semibold">৳{{ number_format($r->amount_poisha / 100, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">No income records.</td></tr>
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
