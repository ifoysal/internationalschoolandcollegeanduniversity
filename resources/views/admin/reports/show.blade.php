@extends('layouts.app')

@section('title', $title.' — '.config('app.name'))

@section('content')
<x-page-header>
    <x-slot name="heading">
        <div>
            <h1 class="h4 mb-0">{{ $title }}</h1>
            <div class="text-muted small"><code>{{ $key }}</code></div>
        </div>
    </x-slot>
    <div class="d-flex gap-2 no-print">
        <a href="{{ route('admin.reports.index') }}" class="btn btn-outline-secondary btn-sm">All reports</a>
        <a href="{{ route('admin.reports.export', array_merge(['key' => $key], request()->query())) }}" class="btn btn-outline-primary btn-sm">Export CSV</a>
        <button onclick="window.print()" class="btn btn-outline-secondary btn-sm">Print</button>
    </div>
</x-page-header>

<div class="card erp-card mb-3 no-print">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small mb-1">Campus</label>
                <select class="form-select form-select-sm" name="campus_id">
                    <option value="">All my campuses</option>
                    @foreach ($campuses as $c)
                        <option value="{{ $c->id }}" @selected(request('campus_id') === $c->id)>{{ $c->name_en }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Academic year</label>
                <select class="form-select form-select-sm" name="academic_year_id">
                    <option value="">All</option>
                    @foreach ($academicYears as $y)
                        <option value="{{ $y->id }}" @selected(request('academic_year_id') === $y->id)>{{ $y->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">From</label>
                <input type="date" class="form-control form-control-sm" name="from" value="{{ request('from') }}">
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">To</label>
                <input type="date" class="form-control form-control-sm" name="to" value="{{ request('to') }}">
            </div>
            <div class="col-md-2"><button class="btn btn-sm btn-outline-secondary w-100">Run</button></div>
        </form>
    </div>
</div>

<div class="card erp-card">
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead>
                <tr>
                    @foreach ($columns as $col)
                        <th>{{ $col }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        @foreach ($row as $cell)
                            <td>{{ $cell }}</td>
                        @endforeach
                    </tr>
                @empty
                    <x-table-empty :colspan="count($columns)">
                        No data for these filters.
                    </x-table-empty>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-body border-top text-muted small">
        {{ count($rows) }} row(s) · generated {{ now()->format('d M Y H:i') }}
    </div>
</div>

<style>
@media print {
    .no-print, nav, .erp-sidebar { display: none !important; }
    .erp-card { border: none !important; box-shadow: none !important; }
}
</style>
@endsection
