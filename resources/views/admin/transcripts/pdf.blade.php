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
    .meta .lbl { color: #64748B; width: 130px; }
    table.res { width: 100%; border-collapse: collapse; margin-top: 8px; }
    table.res th { background: #102B46; color: #fff; font-size: 10px; text-transform: uppercase; padding: 6px 8px; text-align: left; }
    table.res td { border-bottom: 1px solid #E2E8F0; padding: 6px 8px; }
    table.res .num { text-align: right; }
    .summary { margin-top: 14px; font-size: 11px; }
    .foot { margin-top: 30px; font-size: 10px; color: #64748B; text-align: center; border-top: 1px solid #E2E8F0; padding-top: 8px; }
    .verify { margin-top: 10px; font-size: 10px; color: #64748B; }
</style>
</head>
<body>
@php
    $inst = $enrollment->campus?->institution;
    $student = $enrollment->student;
    $profile = $student?->profile;
    $latestCgpa = $results->last()?->cgpa;
    $bn = app()->getLocale() === 'bn';
    $instName = ($bn ? ($inst?->name_bn ?: $inst?->name_en) : $inst?->name_en) ?? config('app.name');
    $studentName = $bn
        ? ($profile?->name_bn ?: $profile?->name_en)
        : ($profile?->name_en ?: $profile?->name_bn);
@endphp
<table class="head"><tr>
    <td>
        <div class="inst-name">{{ $instName }}</div>
        @if ($inst?->name_bn && ! $bn)<div class="inst-sub">{{ $inst->name_bn }}</div>@endif
        @if ($inst?->name_en && $bn)<div class="inst-sub">{{ $inst->name_en }}</div>@endif
        <div class="inst-sub">{{ $bn ? ($enrollment->campus?->name_bn ?: $enrollment->campus?->name_en) : $enrollment->campus?->name_en }}</div>
    </td>
    <td class="doc-title">
        <div class="t">ACADEMIC TRANSCRIPT</div>
        <div style="font-size:11px;margin-top:4px">{{ $record->document_no }}</div>
    </td>
</tr></table>

<table class="meta">
    <tr><td class="lbl">Student name</td><td><strong>{{ $studentName ?? '—' }}</strong></td>
        <td class="lbl">Student ID</td><td>{{ $student?->student_no ?? '—' }}</td></tr>
    <tr><td class="lbl">Program</td><td>{{ $enrollment->program ? ($bn ? ($enrollment->program->name_bn ?: $enrollment->program->name_en) : $enrollment->program->name_en) : '—' }}</td>
        <td class="lbl">Academic year</td><td>{{ $enrollment->academicYear?->name ?? '—' }}</td></tr>
    <tr><td class="lbl">Roll no.</td><td>{{ $enrollment->roll_no ?? '—' }}</td>
        <td class="lbl">Issued on</td><td>{{ $record->issued_at?->format('d M Y') }}</td></tr>
</table>

<table class="res">
    <thead><tr>
        <th>Academic year</th><th>Term</th>
        <th class="num" style="width:80px">GPA</th>
        <th class="num" style="width:80px">CGPA</th>
        <th class="num" style="width:90px">Credits</th>
        <th style="width:110px">Standing</th>
    </tr></thead>
    <tbody>
        @forelse ($results as $r)
        <tr>
            <td>{{ $r->term?->academicYear?->name ?? '—' }}</td>
            <td>{{ $r->term?->name ?? '—' }}</td>
            <td class="num">{{ $r->gpa !== null ? number_format((float) $r->gpa, 2) : '—' }}</td>
            <td class="num">{{ $r->cgpa !== null ? number_format((float) $r->cgpa, 2) : '—' }}</td>
            <td class="num">{{ $r->credits_earned !== null ? number_format((float) $r->credits_earned, 1) : '—' }}</td>
            <td>{{ $r->standing ? ucfirst(str_replace('_', ' ', $r->standing)) : '—' }}</td>
        </tr>
        @empty
        <tr><td colspan="6" style="text-align:center;color:#64748B">No semester results on record.</td></tr>
        @endforelse
    </tbody>
</table>

@if ($latestCgpa !== null)
<div class="summary">
    <strong>Cumulative GPA:</strong> {{ number_format((float) $latestCgpa, 2) }}
</div>
@endif

<div class="verify">
    This is a computer-generated transcript issued under document no.
    <strong>{{ $record->document_no }}</strong>
    @if ($record->issuedBy) by {{ $bn ? ($record->issuedBy->profile?->full_name_bn ?: $record->issuedBy->profile?->full_name_en) : ($record->issuedBy->profile?->full_name_en ?: $record->issuedBy->profile?->full_name_bn) ?? $record->issuedBy->email }}@endif.
</div>

<div class="foot">
    {{ $instName }} · Generated {{ now()->format('d M Y H:i') }} ({{ config('app.timezone') }})
</div>
</body>
</html>
