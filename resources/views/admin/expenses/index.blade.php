@extends('layouts.app')

@section('title', 'Expenses — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Expenses</h1>
    <a href="{{ route('admin.income.index') }}" class="btn btn-outline-secondary btn-sm">Other income</a>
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
                <div class="card-header"><h2 class="h6 mb-0">Record expense</h2></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.expenses.store') }}">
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
                            <select name="category_id" class="form-select">
                                <option value="">Category</option>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6"><input type="date" name="expense_date" class="form-control" value="{{ now()->toDateString() }}" required></div>
                            <div class="col-6"><input type="number" step="0.01" min="0.01" name="amount" class="form-control" placeholder="Amount (৳) *" required></div>
                        </div>
                        <div class="mb-2"><input type="text" name="payee" class="form-control" placeholder="Payee"></div>
                        <div class="mb-2"><input type="text" name="description" class="form-control" placeholder="Description"></div>
                        <div class="mb-3">
                            <select name="payment_method" class="form-select">
                                <option value="cash">Cash</option>
                                <option value="bank_transfer">Bank transfer</option>
                                <option value="cheque">Cheque</option>
                                <option value="bkash">bKash</option>
                                <option value="nagad">Nagad</option>
                            </select>
                        </div>
                        <button class="btn btn-sm btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Record</button>
                    </form>
                </div>
            </div>

            <div class="card erp-card mt-3">
                <div class="card-header"><h2 class="h6 mb-0">Categories</h2></div>
                <div class="card-body">
                    <ul class="list-group list-group-flush mb-3">
                        @forelse ($categories as $cat)
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <span>{{ $cat->name_en }} @if($cat->name_bn)<span class="text-muted small">({{ $cat->name_bn }})</span>@endif
                                    @if($cat->campus_id)<span class="badge bg-light text-dark border ms-1">{{ $cat->campus?->name_en ?? 'campus' }}</span>@else<span class="badge bg-secondary ms-1">All campuses</span>@endif
                                </span>
                                <form method="POST" action="{{ route('admin.expense-categories.destroy', $cat) }}" onsubmit="return confirm('Delete category?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">×</button>
                                </form>
                            </li>
                        @empty
                            <li class="list-group-item px-0 text-muted">No categories.</li>
                        @endforelse
                    </ul>
                    <form method="POST" action="{{ route('admin.expense-categories.store') }}" class="row g-2">
                        @csrf
                        <div class="col-5"><input type="text" name="name_en" class="form-control form-control-sm" placeholder="Name (EN) *" required maxlength="120"></div>
                        <div class="col-4"><input type="text" name="name_bn" class="form-control form-control-sm" placeholder="Name (BN)"></div>
                        <div class="col-3">
                            <select name="campus_id" class="form-select form-select-sm">
                                <option value="">All campuses</option>
                                @foreach ($campuses as $c)
                                    <option value="{{ $c->id }}">{{ $c->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12"><button class="btn btn-sm btn-outline-primary">Add category</button></div>
                    </form>
                </div>
            </div>
        @endif
    </div>

    <div class="col-lg-8">
        <div class="card erp-card">
            <div class="card-body border-bottom">
                <form method="GET" class="row g-2 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label mb-1">Status</label>
                        <select class="form-select" name="status">
                            <option value="">All</option>
                            @foreach (['pending', 'approved', 'paid', 'rejected'] as $s)
                                <option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-auto"><button class="btn btn-outline-secondary">Filter</button></div>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>No</th><th>Date</th><th>Campus</th><th>Category</th><th>Payee</th><th class="text-end">Amount</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        @forelse ($expenses as $e)
                            <tr>
                                <td><code>{{ $e->expense_no }}</code></td>
                                <td>{{ $e->expense_date }}</td>
                                <td>{{ $e->campus?->name_en }}</td>
                                <td>{{ $e->category?->name_en ?? '—' }}</td>
                                <td>{{ $e->payee ?? '—' }}</td>
                                <td class="fw-semibold">৳{{ number_format($e->amount_poisha / 100, 2) }}</td>
                                <td><span class="badge {{ ['pending' => 'bg-warning text-dark', 'approved' => 'bg-primary', 'paid' => 'bg-success', 'rejected' => 'bg-danger'][$e->status] ?? 'bg-secondary' }}">{{ ucfirst($e->status) }}</span></td>
                                <td class="text-end">
                                    @if(auth()->user()->hasPermission('accounts.manage'))
                                        @if($e->status === 'pending')
                                            <form method="POST" action="{{ route('admin.expenses.decide', $e) }}" class="d-inline">
                                                @csrf
                                                <input type="hidden" name="decision" value="approved">
                                                <button class="btn btn-sm btn-outline-success">Approve</button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.expenses.decide', $e) }}" class="d-inline" onsubmit="return confirm('Reject this expense?')">
                                                @csrf
                                                <input type="hidden" name="decision" value="rejected">
                                                <button class="btn btn-sm btn-outline-danger">Reject</button>
                                            </form>
                                        @elseif($e->status === 'approved')
                                            <form method="POST" action="{{ route('admin.expenses.pay', $e) }}" class="d-inline" onsubmit="return confirm('Pay and post journal?')">
                                                @csrf
                                                <button class="btn btn-sm btn-success">Pay</button>
                                            </form>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-4">No expenses.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($expenses->hasPages())
                <div class="card-body border-top">{{ $expenses->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
