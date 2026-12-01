@extends('layouts.app')

@section('title', 'Payroll run — '.config('app.name'))

@section('content')
<x-page-header>
    <x-slot name="heading">
        <div>
            <h1 class="h4 mb-0">Payroll — {{ $run->period?->name }} · {{ $run->campus?->name_en }}</h1>
            <div class="text-muted small">
                {{ $run->period?->starts_on?->toDateString() }} → {{ $run->period?->ends_on?->toDateString() }}
                · <span class="badge {{ ['draft' => 'bg-secondary', 'approved' => 'bg-primary', 'paid' => 'bg-success'][$run->status] ?? 'bg-secondary' }}">{{ ucfirst($run->status) }}</span>
            </div>
        </div>
    </x-slot>
    <a href="{{ route('admin.payroll.index') }}" class="btn btn-outline-secondary">Back</a>
</x-page-header>

@if (session('status'))
    <div class="alert alert-success py-2">{{ session('status') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
@endif

@php $canManage = auth()->user()->hasPermission('payroll.manage'); @endphp

<div class="card erp-card mb-3">
    <div class="card-body">
        <div class="d-flex gap-2 flex-wrap">
            @if($canManage && $run->status === 'draft')
                <form method="POST" action="{{ route('admin.payroll.recalculate', $run) }}">
                    @csrf
                    <button class="btn btn-outline-secondary btn-sm">Recalculate</button>
                </form>
                <form method="POST" action="{{ route('admin.payroll.approve', $run) }}" onsubmit="return confirm('Approve this payroll run?')">
                    @csrf
                    <button class="btn btn-primary btn-sm">Approve</button>
                </form>
            @endif
            @if($canManage && $run->status === 'approved')
                <form method="POST" action="{{ route('admin.payroll.pay', $run) }}" class="d-flex gap-2 align-items-center">
                    @csrf
                    <select name="method_id" class="form-select form-select-sm" style="width:auto" required>
                        @foreach ($methods as $m)
                            <option value="{{ $m->id }}">{{ $m->name_en }}</option>
                        @endforeach
                    </select>
                    <input type="date" name="paid_on" class="form-control form-control-sm" style="width:auto" value="{{ now()->toDateString() }}" required>
                    <input type="text" name="reference" class="form-control form-control-sm" placeholder="Reference" style="width:140px">
                    <button class="btn btn-success btn-sm" onclick="return confirm('Pay all approved items and post the salary journal?')">Pay &amp; post</button>
                </form>
            @endif
        </div>
    </div>
</div>

<div class="card erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>Employee</th><th>Gross</th><th>Deductions</th><th>Net</th><th>Status</th><th>Earnings / Deductions</th></tr>
            </thead>
            <tbody>
                @php $totGross = 0; $totDed = 0; $totNet = 0; @endphp
                @forelse ($run->items as $item)
                    @php $totGross += $item->gross_poisha; $totDed += $item->deduction_poisha; $totNet += $item->net_poisha; @endphp
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $item->employee?->user?->display_name ?? $item->employee?->employee_no ?? '—' }}</div>
                            <div class="text-muted small">{{ $item->employee?->employee_no }}</div>
                        </td>
                        <td>{{ \App\Support\Money::format($item->gross_poisha) }}</td>
                        <td>{{ \App\Support\Money::format($item->deduction_poisha) }}</td>
                        <td class="fw-semibold">{{ \App\Support\Money::format($item->net_poisha) }}</td>
                        <td><span class="badge {{ ['calculated' => 'bg-secondary', 'approved' => 'bg-primary', 'paid' => 'bg-success'][$item->status] ?? 'bg-secondary' }}">{{ ucfirst($item->status) }}</span></td>
                        <td class="small">
                            @foreach ($item->components as $c)
                                <span class="badge {{ $c->component_type === 'earning' ? 'bg-success' : 'bg-danger' }} me-1">
                                    {{ $c->component?->name_en ?? $c->component_type }} {{ \App\Support\Money::format($c->amount_poisha, 0) }}
                                </span>
                            @endforeach
                        </td>
                    </tr>
                @empty
                    <x-table-empty :colspan="6">
                        No payroll items — no active salary assignments in this period.
                    </x-table-empty>
                @endforelse
            </tbody>
            @if ($run->items->isNotEmpty())
                <tfoot>
                    <tr>
                        <th>TOTALS</th>
                        <th>{{ \App\Support\Money::format($totGross) }}</th>
                        <th>{{ \App\Support\Money::format($totDed) }}</th>
                        <th>{{ \App\Support\Money::format($totNet) }}</th>
                        <th colspan="2"></th>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>
@endsection
