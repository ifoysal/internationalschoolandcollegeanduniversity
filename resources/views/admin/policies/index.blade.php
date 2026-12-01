@extends('layouts.app')

@section('title', 'Academic policies — '.config('app.name'))

@section('content')
<x-page-header>
    <x-slot name="heading">
        <h1 class="h4 mb-0">Promotion &amp; graduation policies</h1>
    </x-slot>
    <div class="d-flex gap-2">
        @if(auth()->user()->hasPermission('programs.manage'))
            <a href="{{ route('admin.policies.create', 'promotion') }}" class="btn btn-primary">New promotion policy</a>
            <a href="{{ route('admin.policies.create', 'graduation') }}" class="btn btn-outline-primary">New graduation policy</a>
        @endif
    </div>
</x-page-header>

<div class="card erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>Program</th><th>Campus</th><th>Promotion policies</th><th>Graduation policies</th></tr>
            </thead>
            <tbody>
                @forelse ($programs as $program)
                    <tr>
                        <td><code>{{ $program->code }}</code> {{ $program->name_en }}</td>
                        <td>{{ $program->campus?->name_en }}</td>
                        <td>
                            @forelse ($program->promotionPolicies as $p)
                                <div class="small">{{ $p->name }} <span class="text-muted">(from {{ $p->effective_from?->toDateString() ?? '—' }}@if($p->min_attendance_pct !== null), att ≥ {{ $p->min_attendance_pct }}%@endif @if($p->min_gpa !== null), GPA ≥ {{ $p->min_gpa }}@endif)</span></div>
                            @empty
                                <span class="text-muted">—</span>
                            @endforelse
                        </td>
                        <td>
                            @forelse ($program->graduationPolicies as $g)
                                <div class="small">{{ $g->name }} <span class="text-muted">(from {{ $g->effective_from?->toDateString() ?? '—' }}@if($g->min_cgpa !== null), CGPA ≥ {{ $g->min_cgpa }}@endif @if($g->min_credits !== null), credits ≥ {{ $g->min_credits }}@endif)</span></div>
                            @empty
                                <span class="text-muted">—</span>
                            @endforelse
                        </td>
                    </tr>
                @empty
                    <x-table-empty :colspan="4">
                        No programs found.
                    </x-table-empty>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($programs->hasPages())
        <div class="card-body border-top">{{ $programs->links() }}</div>
    @endif
</div>
@endsection
