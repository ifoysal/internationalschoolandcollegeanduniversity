@extends('layouts.app')

@section('title', 'Journal entries — '.config('app.name'))

@section('content')
<x-page-header>
    <x-slot name="heading">
        <h1 class="h4 mb-0">Journal entries</h1>
    </x-slot>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.reports.trial-balance') }}" class="btn btn-outline-secondary btn-sm">Trial balance</a>
        <a href="{{ route('admin.reports.ledger') }}" class="btn btn-outline-secondary btn-sm">Ledger</a>
        <a href="{{ route('admin.reports.cashbook') }}" class="btn btn-outline-secondary btn-sm">Cashbook</a>
    </div>
</x-page-header>

<div class="card erp-card mb-3">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-2"><input type="text" name="q" class="form-control" placeholder="Entry no / memo" value="{{ request('q') }}"></div>
            <div class="col-md-2">
                <select name="source_type" class="form-select">
                    <option value="">All sources</option>
                    @foreach ($sourceTypes as $st)
                        <option value="{{ $st }}" @selected(request('source_type') === $st)>{{ $st }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2"><input type="date" name="from" class="form-control" value="{{ request('from') }}"></div>
            <div class="col-md-2"><input type="date" name="to" class="form-control" value="{{ request('to') }}"></div>
            <div class="col-auto"><button class="btn btn-outline-secondary">Filter</button></div>
        </form>
    </div>
</div>

<div class="card erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>Entry</th><th>Date</th><th>Source</th><th>Memo</th><th class="text-end">Debit</th><th class="text-end">Credit</th><th>Posted by</th><th></th></tr>
            </thead>
            <tbody>
                @forelse ($entries as $e)
                    <tr>
                        <td><code>{{ $e->entry_no }}</code></td>
                        <td>{{ $e->posted_on->toDateString() }}</td>
                        <td>{{ $e->source_type ?? '—' }}</td>
                        <td>{{ $e->memo }}</td>
                        <td class="text-end">{{ \App\Support\Money::format($e->total_debit_poisha) }}</td>
                        <td class="text-end">{{ \App\Support\Money::format($e->total_credit_poisha) }}</td>
                        <td>{{ $e->postedBy?->display_name ?? '—' }}</td>
                        <td class="text-end"><a href="{{ route('admin.journals.show', $e) }}" class="btn btn-sm btn-outline-primary">Open</a></td>
                    </tr>
                @empty
                    <x-table-empty :colspan="8">
                        No journal entries.
                    </x-table-empty>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($entries->hasPages())
        <div class="card-body border-top">{{ $entries->links() }}</div>
    @endif
</div>
@endsection
