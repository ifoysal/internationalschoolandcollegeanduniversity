@php($bnLocale = app()->getLocale() === 'bn')
<div class="card erp-card h-100">
    <div class="card-body d-flex flex-column">
        <div class="d-flex justify-content-between align-items-start mb-2">
            <div>
                <div class="fw-semibold">{{ $child['student']->profile?->name_en ?? $child['student']->student_no }}</div>
                <div class="text-muted small">{{ $child['student']->student_no }}</div>
            </div>
            <span class="badge {{ $child['student']->status === 'active' ? 'bg-success' : 'bg-secondary' }}">{{ $child['student']->status }}</span>
        </div>

        @php($enrollment = $child['enrollments']->sortByDesc('created_at')->first())
        @if ($enrollment)
            <div class="small text-muted mb-2">
                {{ $enrollment->program?->name_en ?? '—' }}
                · {{ $enrollment->class?->name_en ?? '—' }}{{ $enrollment->section ? ' '.$enrollment->section->name : '' }}
                · {{ $enrollment->academicYear?->name ?? '—' }}
            </div>
            <div class="small text-muted mb-3">
                {{ $bnLocale && $enrollment->campus?->name_bn ? $enrollment->campus->name_bn : $enrollment->campus?->name_en }}
            </div>
        @else
            <p class="text-muted small mb-3">{{ __('portal.self.no_enrollments') }}</p>
        @endif

        <div class="row g-2 small mb-3">
            <div class="col-6">
                <div class="text-muted">{{ __('portal.self.attendance') }}</div>
                <div class="fw-semibold">
                    @if ($child['attendance_pct'] !== null)
                        {{ $child['attendance_pct'] }}%
                    @else
                        —
                    @endif
                </div>
            </div>
            <div class="col-6">
                <div class="text-muted">{{ __('portal.self.balance') }}</div>
                <div class="fw-semibold {{ $child['balance_poisha'] > 0 ? 'text-danger' : '' }}">
                    {{ \App\Support\Money::format($child['balance_poisha']) }}
                </div>
            </div>
        </div>

        <a href="{{ route('parent.children.show', $child['student']) }}" class="btn btn-sm btn-outline-primary mt-auto">
            {{ __('portal.parent.view_details') }}
        </a>
    </div>
</div>
