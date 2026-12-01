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
                            @if ($card['attendance_below_min'] ?? false)
                                <span class="badge bg-danger-subtle text-danger border">{{ __('portal.self.below_min_attendance') }}</span>
                            @endif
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

            @if ($card['homework']->isNotEmpty() || $card['assignments']->isNotEmpty())
                <h6 class="text-muted">{{ __('portal.self.coursework') }}</h6>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th>{{ __('portal.self.title') }}</th>
                                <th>{{ __('portal.self.subject') }}</th>
                                <th>{{ __('portal.self.due_on') }}</th>
                                <th>{{ __('portal.self.my_submission') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($card['assignments'] as $assignment)
                                <tr>
                                    <td>
                                        {{ $assignment->title }}
                                        @if ($assignment->max_marks)
                                            <span class="text-muted small">({{ $assignment->max_marks }} {{ __('portal.self.marks') }})</span>
                                        @endif
                                    </td>
                                    <td>{{ $assignment->subject?->name_en ?? '—' }}</td>
                                    <td>{{ $assignment->due_on?->toDateString() ?? '—' }}</td>
                                    <td class="small">
                                        @php($sub = $assignment->mySubmission)
                                        @if ($sub)
                                            {{ $sub->status }}@if ($sub->marks !== null) · {{ $sub->marks }} {{ __('portal.self.marks') }}@endif
                                            @if (($canSubmit ?? false) && $assignment->status === 'published' && $sub->status === 'returned' && $sub->marks === null)
                                                <form method="POST" action="{{ route('student.assignments.submit', $assignment) }}" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-outline-primary ms-1">{{ __('portal.student.resubmit') }}</button>
                                                </form>
                                            @endif
                                        @else
                                            <span class="text-muted">{{ __('portal.self.not_submitted') }}</span>
                                            @if (($canSubmit ?? false) && $assignment->status === 'published')
                                                <form method="POST" action="{{ route('student.assignments.submit', $assignment) }}" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-outline-primary ms-1">{{ __('portal.student.submit') }}</button>
                                                </form>
                                            @endif
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                            @foreach ($card['homework'] as $hw)
                                <tr>
                                    <td>{{ $hw->title }}</td>
                                    <td>{{ $hw->subject?->name_en ?? '—' }}</td>
                                    <td>{{ $hw->due_on?->toDateString() ?? '—' }}</td>
                                    <td class="small">
                                        @php($hwSub = $hw->mySubmission)
                                        @if ($hwSub)
                                            {{ $hwSub->status }}@if ($hwSub->marks !== null) · {{ $hwSub->marks }} {{ __('portal.self.marks') }}@endif
                                            @if (($canSubmit ?? false) && $hwSub->status === 'returned' && $hwSub->marks === null)
                                                <form method="POST" action="{{ route('student.homework.submit', $hw) }}" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-outline-primary ms-1">{{ __('portal.student.resubmit') }}</button>
                                                </form>
                                            @endif
                                        @else
                                            <span class="text-muted">{{ __('portal.self.not_submitted') }}</span>
                                            @if ($canSubmit ?? false)
                                                <form method="POST" action="{{ route('student.homework.submit', $hw) }}" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-outline-primary ms-1">{{ __('portal.student.submit') }}</button>
                                                </form>
                                            @else
                                                <span class="text-muted">{{ __('portal.self.homework_label') }}</span>
                                            @endif
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            @if ($card['invoices']->isNotEmpty() || $card['payments']->isNotEmpty())
                <h6 class="text-muted">{{ __('portal.self.fees') }}</h6>
                @if ($card['invoices']->isNotEmpty())
                    <div class="table-responsive mb-3">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>{{ __('portal.self.invoice') }}</th>
                                    <th>{{ __('portal.self.issue_date') }}</th>
                                    <th>{{ __('portal.self.due_date') }}</th>
                                    <th>{{ __('portal.self.total') }}</th>
                                    <th>{{ __('portal.self.paid') }}</th>
                                    <th>{{ __('portal.self.balance') }}</th>
                                    <th>{{ __('portal.self.status') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($card['invoices'] as $invoice)
                                    <tr>
                                        <td>
                                            {{ $invoice->invoice_no }}
                                            <div class="text-muted small">
                                                @foreach ($invoice->items->take(3) as $item)
                                                    {{ $item->description }} ({{ \App\Support\Money::format($item->total_poisha) }})@if (! $loop->last), @endif
                                                @endforeach
                                                @if ($invoice->items->count() > 3)…@endif
                                            </div>
                                        </td>
                                        <td>{{ $invoice->issue_date ?? '—' }}</td>
                                        <td>{{ $invoice->due_date ?? '—' }}</td>
                                        <td>{{ \App\Support\Money::format($invoice->total_poisha) }}</td>
                                        <td>{{ \App\Support\Money::format($invoice->paid_poisha) }}</td>
                                        <td>{{ \App\Support\Money::format($invoice->balance_poisha) }}</td>
                                        <td>
                                            <span class="badge bg-{{ $invoice->status === 'paid' ? 'success' : ($invoice->status === 'partial' ? 'warning text-dark' : 'info text-dark') }}">{{ $invoice->status }}</span>
                                            @if (in_array($invoice->status, ['issued', 'partial']) && $invoice->balance_poisha > 0)
                                                <div class="mt-1">
                                                    <a href="{{ route('payments.checkout', $invoice) }}" class="btn btn-sm btn-outline-success py-0">{{ __('portal.payments.pay_now') }}</a>
                                                </div>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                @if ($card['payments']->isNotEmpty())
                    <h6 class="text-muted">{{ __('portal.self.payments') }}</h6>
                    <ul class="list-unstyled mb-0 small">
                        @foreach ($card['payments'] as $allocation)
                            <li class="d-flex justify-content-between border-bottom py-1">
                                <span>
                                    {{ $allocation->payment?->receipt_no ?? '—' }}
                                    <span class="text-muted">· {{ $allocation->invoice?->invoice_no }} · {{ $allocation->payment?->method?->name_en ?? '—' }}</span>
                                </span>
                                <span>{{ \App\Support\Money::format($allocation->amount_poisha) }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            @endif
        @endif

        @if ($card['library']['issues']->isNotEmpty() || $card['library']['reservations']->isNotEmpty() || $card['library']['fines']->isNotEmpty())
            <h6 class="text-muted">{{ __('portal.self.library') }}</h6>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('portal.self.book') }}</th>
                            <th>{{ __('portal.self.due_on') }}</th>
                            <th>{{ __('portal.self.status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($card['library']['issues'] as $issue)
                            <tr>
                                <td>{{ $issue->copy?->book?->title_en ?? '—' }}</td>
                                <td>{{ $issue->due_at?->format('d M Y') }}</td>
                                <td>
                                    <span class="badge {{ $issue->isOverdue() ? 'bg-danger' : 'bg-info text-dark' }}">
                                        {{ $issue->isOverdue() ? __('portal.self.overdue') : __('portal.self.issued') }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                        @foreach ($card['library']['reservations'] as $reservation)
                            <tr>
                                <td>{{ $reservation->book?->title_en ?? '—' }}</td>
                                <td>{{ $reservation->expires_at?->format('d M Y') ?? '—' }}</td>
                                <td><span class="badge bg-secondary">{{ __('portal.self.reserved') }}</span></td>
                            </tr>
                        @endforeach
                        @foreach ($card['library']['fines'] as $fine)
                            <tr>
                                <td>{{ __('portal.self.library_fine') }}</td>
                                <td>—</td>
                                <td><span class="badge bg-warning text-dark">{{ \App\Support\Money::format($fine->amount_poisha) }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if ($card['documents']->isNotEmpty())
            <h6 class="text-muted">{{ __('portal.self.documents') }}</h6>
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <tbody>
                        @foreach ($card['documents'] as $doc)
                            <tr>
                                <td>{{ $doc->type }}</td>
                                <td>{{ $doc->file?->original_name ?? '—' }}</td>
                                <td>
                                    @if ($doc->verified_at)
                                        <span class="badge bg-success">{{ __('portal.self.verified') }}</span>
                                    @else
                                        <span class="badge bg-secondary">{{ __('portal.self.pending') }}</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    @if ($doc->file)
                                        <a href="{{ route('self.documents.student.download', $doc) }}" class="btn btn-sm btn-outline-secondary">{{ __('portal.self.download') }}</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if ($card['transport']->isNotEmpty())
            <h6 class="text-muted">{{ __('portal.self.transport') }}</h6>
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <tbody>
                        @foreach ($card['transport'] as $alloc)
                            <tr>
                                <td>{{ $alloc->route?->name_en ?? '—' }}</td>
                                <td>{{ $alloc->stop?->name_en ?? '—' }}</td>
                                <td>{{ $alloc->vehicle?->vehicle_no ?? '—' }}</td>
                                <td class="text-end">
                                    <span class="badge bg-info text-dark">{{ __('portal.self.active') }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if ($card['hostel']->isNotEmpty())
            <h6 class="text-muted">{{ __('portal.self.hostel') }}</h6>
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <tbody>
                        @foreach ($card['hostel'] as $alloc)
                            <tr>
                                <td>{{ $alloc->hostel?->name_en ?? '—' }}</td>
                                <td>{{ $alloc->room?->room_no ?? '—' }}</td>
                                <td>{{ $alloc->bed?->bed_no ?? '—' }}</td>
                                <td class="text-end">
                                    @if ($alloc->monthly_fee_poisha)
                                        <span class="text-muted small">{{ \App\Support\Money::format($alloc->monthly_fee_poisha) }}/{{ __('portal.self.month') }}</span>
                                    @else
                                        <span class="badge bg-info text-dark">{{ __('portal.self.active') }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
