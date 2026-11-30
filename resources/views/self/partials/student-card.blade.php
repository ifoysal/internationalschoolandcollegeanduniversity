@php($card = $card)
<div class="card erp-card mb-4">
    <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
        <div>
            <span class="fw-semibold">{{ $card['student']->profile?->name_en ?? $card['student']->student_no }}</span>
            <span class="text-muted small ms-2">{{ $card['student']->student_no }}</span>
        </div>
        <span class="badge {{ $card['student']->status === 'active' ? 'bg-success' : 'bg-secondary' }}">{{ $card['student']->status }}</span>
    </div>
    <div class="card-body">
        @if ($card['enrollments']->isEmpty())
            <p class="text-muted mb-0">{{ __('portal.self.no_enrollments') }}</p>
        @else
            <div class="table-responsive mb-3">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('portal.self.program') }}</th>
                            <th>{{ __('portal.self.class') }}</th>
                            <th>{{ __('portal.self.section') }}</th>
                            <th>{{ __('portal.self.year') }}</th>
                            <th>{{ __('portal.self.campus') }}</th>
                            <th>{{ __('portal.self.semester_result') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($card['enrollments'] as $enrollment)
                            @php($sr = $card['semesterResults'][$enrollment->id] ?? null)
                            <tr>
                                <td>{{ $enrollment->program?->name_en ?? '—' }}</td>
                                <td>{{ $enrollment->class?->name_en ?? '—' }}</td>
                                <td>{{ $enrollment->section?->name ?? '—' }}</td>
                                <td>{{ $enrollment->academicYear?->name ?? '—' }}</td>
                                <td>{{ $enrollment->campus?->name_en ?? '—' }}</td>
                                <td class="small">
                                    @if ($sr)
                                        {{ $sr->term?->name }}: CGPA {{ $sr->cgpa ?? '—' }}
                                        @if ($sr->standing) · {{ $sr->standing }} @endif
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="d-flex gap-4 mb-3">
                <div>
                    <div class="text-muted small">{{ __('portal.self.attendance') }}</div>
                    <div class="fw-semibold">
                        @if ($card['attendance_pct'] !== null)
                            {{ $card['attendance_pct'] }}% <span class="text-muted small">({{ $card['attendance_total'] }})</span>
                        @else
                            —
                        @endif
                    </div>
                </div>
            </div>

            @if ($card['results']->isNotEmpty())
                <h6 class="text-muted">{{ __('portal.self.recent_results') }}</h6>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th>{{ __('portal.self.exam') }}</th>
                                <th>{{ __('portal.self.total_marks') }}</th>
                                <th>{{ __('portal.self.gpa') }}</th>
                                <th>{{ __('portal.self.result') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($card['results'] as $result)
                                <tr>
                                    <td>
                                        @if ($result->candidate && $card['publishedExamIds']->contains($result->candidate->exam_id))
                                            <a href="{{ route('self.results.show', $result->candidate) }}">{{ $result->candidate->exam?->name ?? '—' }}</a>
                                        @else
                                            {{ $result->candidate?->exam?->name ?? '—' }}
                                        @endif
                                    </td>
                                    <td>{{ $result->total_marks ?? '—' }}</td>
                                    <td>{{ $result->gpa ?? '—' }}</td>
                                    <td>{{ $result->result_status ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        @endif
    </div>
</div>
