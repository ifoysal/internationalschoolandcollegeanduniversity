@extends('layouts.app')

@section('title', 'Chart of accounts — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Chart of accounts</h1>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.journals.index') }}" class="btn btn-outline-secondary btn-sm">Journals</a>
        <a href="{{ route('admin.reports.trial-balance') }}" class="btn btn-outline-secondary btn-sm">Trial balance</a>
    </div>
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
                <div class="card-header"><h2 class="h6 mb-0">New account</h2></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.accounts.store') }}">
                        @csrf
                        <div class="row g-2 mb-2">
                            <div class="col-4"><input type="text" name="code" class="form-control" placeholder="Code *" required maxlength="30"></div>
                            <div class="col-8">
                                <select name="type" class="form-select" required>
                                    @foreach ($types as $t)
                                        <option value="{{ $t }}">{{ ucfirst($t) }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="mb-2"><input type="text" name="name_en" class="form-control" placeholder="Name (EN) *" required maxlength="160"></div>
                        <div class="mb-2"><input type="text" name="name_bn" class="form-control" placeholder="Name (BN)"></div>
                        <div class="mb-2">
                            <select name="parent_id" class="form-select">
                                <option value="">No parent</option>
                                @foreach ($accounts as $a)
                                    <option value="{{ $a->id }}">{{ $a->code }} — {{ $a->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" name="is_postable" value="1" id="postable" checked>
                            <label class="form-check-label" for="postable">Postable (accepts journal lines)</label>
                        </div>
                        <button class="btn btn-sm btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">Add account</button>
                    </form>
                </div>
            </div>
        @endif
    </div>

    <div class="col-lg-8">
        <div class="card erp-card">
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead><tr><th>Code</th><th>Name</th><th>Type</th><th>Parent</th><th>Postable</th></tr></thead>
                    <tbody>
                        @forelse ($accounts as $a)
                            <tr>
                                <td><code>{{ $a->code }}</code></td>
                                <td>{{ $a->name_en }} @if($a->name_bn)<span class="text-muted small">({{ $a->name_bn }})</span>@endif</td>
                                <td><span class="badge bg-secondary">{{ $a->type }}</span></td>
                                <td>{{ $a->parent?->code ?? '—' }}</td>
                                <td>{!! $a->is_postable ? '<span class="badge bg-success">yes</span>' : '<span class="badge bg-dark">no</span>' !!}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">No accounts.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
