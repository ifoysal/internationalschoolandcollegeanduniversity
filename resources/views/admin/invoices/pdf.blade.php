<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    body { font-family: 'Noto Sans Bengali', 'DejaVu Sans', sans-serif; font-size: 12px; color: #1c2733; }
    .head { width: 100%; border-bottom: 3px solid #102B46; padding-bottom: 10px; margin-bottom: 16px; }
    .head td { vertical-align: top; }
    .inst-name { font-size: 18px; font-weight: bold; color: #102B46; }
    .inst-sub { font-size: 10px; color: #64748B; }
    .doc-title { text-align: right; }
    .doc-title .t { font-size: 16px; font-weight: bold; color: #147D83; }
    .meta { width: 100%; margin-bottom: 14px; }
    .meta td { padding: 2px 0; font-size: 11px; }
    .meta .lbl { color: #64748B; width: 110px; }
    table.items { width: 100%; border-collapse: collapse; margin-top: 8px; }
    table.items th { background: #102B46; color: #fff; font-size: 10px; text-transform: uppercase; padding: 6px 8px; text-align: left; }
    table.items td { border-bottom: 1px solid #E2E8F0; padding: 6px 8px; }
    table.items .num { text-align: right; }
    tfoot td { font-weight: bold; }
    .totals { width: 280px; margin-left: auto; margin-top: 10px; }
    .totals td { padding: 3px 8px; font-size: 12px; }
    .totals .lbl { text-align: right; color: #64748B; }
    .totals .val { text-align: right; font-weight: bold; }
    .status { display: inline-block; padding: 2px 10px; border-radius: 10px; font-size: 10px; font-weight: bold; text-transform: uppercase; }
    .s-issued, .s-partial { background: #E5B65C; color: #102B46; }
    .s-paid { background: #147D83; color: #fff; }
    .s-draft { background: #E2E8F0; color: #334155; }
    .s-cancelled { background: #475569; color: #fff; }
    .foot { margin-top: 30px; font-size: 10px; color: #64748B; text-align: center; border-top: 1px solid #E2E8F0; padding-top: 8px; }
</style>
</head>
<body>
@php
    $inst = $invoice->institution;
    $statusClass = 's-'.strtolower($invoice->status);
    $bn = app()->getLocale() === 'bn';
    $instName = ($bn ? ($inst?->name_bn ?: $inst?->name_en) : $inst?->name_en) ?? config('app.name');
@endphp
<table class="head"><tr>
    <td>
        <div class="inst-name">{{ $instName }}</div>
        @if ($inst?->name_bn && ! $bn)<div class="inst-sub">{{ $inst->name_bn }}</div>@endif
        @if ($inst?->name_en && $bn)<div class="inst-sub">{{ $inst->name_en }}</div>@endif
        @if ($inst?->eiin)<div class="inst-sub">EIIN: {{ $inst->eiin }}</div>@endif
        <div class="inst-sub">{{ $bn ? ($invoice->campus?->name_bn ?: $invoice->campus?->name_en) : $invoice->campus?->name_en }}</div>
    </td>
    <td class="doc-title">
        <div class="t">INVOICE</div>
        <div style="font-size:11px;margin-top:4px"><strong>{{ $invoice->invoice_no }}</strong></div>
        <div style="margin-top:4px"><span class="status {{ $statusClass }}">{{ ucfirst($invoice->status) }}</span></div>
    </td>
</tr></table>

<table class="meta"><tr>
    <td class="lbl">Bill to</td>
    <td><strong>{{ $invoice->billing_name_snapshot ?? ($bn ? ($invoice->student?->profile?->name_bn ?: $invoice->student?->profile?->name_en) : $invoice->student?->profile?->name_en) ?? '—' }}</strong>
        @if ($invoice->student?->student_no)<br><span style="color:#64748B">ID: {{ $invoice->student->student_no }}</span>@endif
    </td>
    <td class="lbl">Issue date</td><td>{{ $invoice->issue_date?->toDateString() ?? '—' }}</td>
    <td class="lbl">Due date</td><td>{{ $invoice->due_date?->toDateString() ?? '—' }}</td>
</tr></table>

<table class="items">
    <thead><tr>
        <th style="width:60px">#</th><th>Description</th><th>Fee type</th>
        <th class="num" style="width:110px">Amount (BDT)</th>
    </tr></thead>
    <tbody>
        @foreach ($invoice->items as $i => $item)
        <tr>
            <td>{{ $i + 1 }}</td>
            <td>{{ $item->description }}</td>
            <td>{{ $item->feeType ? ($bn ? ($item->feeType->name_bn ?: $item->feeType->name_en) : $item->feeType->name_en) : '—' }}</td>
            <td class="num">{{ number_format($item->total_poisha / 100, 2) }}</td>
        </tr>
        @endforeach
    </tbody>
</table>

<table class="totals">
    <tr><td class="lbl">Total</td><td class="val">{{ number_format($invoice->total_poisha / 100, 2) }}</td></tr>
    <tr><td class="lbl">Paid</td><td class="val">{{ number_format($invoice->paid_poisha / 100, 2) }}</td></tr>
    <tr><td class="lbl">Balance due</td><td class="val" style="color:#B91C1C">{{ number_format($invoice->balance_poisha / 100, 2) }}</td></tr>
</table>

@if ($invoice->allocations->isNotEmpty())
<div style="margin-top:18px">
    <div style="font-weight:bold;font-size:11px;margin-bottom:4px">Payments received</div>
    <table class="items">
        <thead><tr><th>Receipt</th><th>Date</th><th>Method</th><th class="num">Amount (BDT)</th></tr></thead>
        <tbody>
            @foreach ($invoice->allocations as $alloc)
            <tr>
                <td>{{ $alloc->payment?->receipt_no ?? '—' }}</td>
                <td>{{ $alloc->payment?->received_at?->format('Y-m-d') ?? '—' }}</td>
                <td>{{ $alloc->payment?->method ? ($bn ? ($alloc->payment->method->name_bn ?: $alloc->payment->method->name_en) : $alloc->payment->method->name_en) : '—' }}</td>
                <td class="num">{{ number_format($alloc->amount_poisha / 100, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif

<div class="foot">
    {{ $instName }} · Generated {{ now()->format('d M Y H:i') }} ({{ config('app.timezone') }})
</div>
</body>
</html>
