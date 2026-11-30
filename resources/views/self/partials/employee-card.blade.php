<h2 class="h6 text-muted text-uppercase mb-3">{{ __('portal.self.my_work') }}</h2>
<div class="card erp-card mb-4">
    <div class="card-body">
        <div class="row mb-3">
            <div class="col-md-3">
                <div class="text-muted small">{{ __('portal.self.employee_no') }}</div>
                <div>{{ $emp['employee']->employee_no }}</div>
            </div>
            <div class="col-md-3">
                <div class="text-muted small">{{ __('portal.self.designation') }}</div>
                <div>{{ $emp['employee']->designation?->name_en ?? '—' }}</div>
            </div>
            <div class="col-md-3">
                <div class="text-muted small">{{ __('portal.self.department') }}</div>
                <div>{{ $emp['employee']->department?->name_en ?? '—' }}</div>
            </div>
            <div class="col-md-3">
                <div class="text-muted small">{{ __('portal.self.campus') }}</div>
                <div>{{ $emp['employee']->campus?->name_en ?? '—' }}</div>
            </div>
        </div>

        @if ($emp['assignments']->isNotEmpty())
            <h6 class="text-muted">{{ __('portal.self.teaching_assignments') }}</h6>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('portal.self.year') }}</th>
                            <th>{{ __('portal.self.class') }}</th>
                            <th>{{ __('portal.self.section') }}</th>
                            <th>{{ __('portal.self.subject') }}</th>
                            <th>{{ __('portal.self.role') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($emp['assignments'] as $assignment)
                            <tr>
                                <td>{{ $assignment->academicYear?->name ?? '—' }}</td>
                                <td>{{ $assignment->class?->name_en ?? '—' }}</td>
                                <td>{{ $assignment->section?->name ?? '—' }}</td>
                                <td>{{ $assignment->subject?->name_en ?? '—' }}</td>
                                <td>{{ $assignment->role }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="text-muted mb-0">{{ __('portal.self.no_assignments') }}</p>
        @endif

        @if ($emp['payslips']->isNotEmpty())
            <h6 class="text-muted mt-3">{{ __('portal.self.payslips') }}</h6>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('portal.self.period') }}</th>
                            <th>{{ __('portal.self.gross') }}</th>
                            <th>{{ __('portal.self.deduction') }}</th>
                            <th>{{ __('portal.self.net') }}</th>
                            <th>{{ __('portal.self.status') }}</th>
                            <th>{{ __('portal.self.paid_on') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($emp['payslips'] as $item)
                            <tr>
                                <td>
                                    {{ $item->run?->period?->name ?? '—' }}
                                    <div class="text-muted small">
                                        @foreach ($item->components->take(4) as $c)
                                            {{ $c->component?->name_en ?? '—' }}: {{ \App\Support\Money::format($c->amount_poisha) }}@if (! $loop->last), @endif
                                        @endforeach
                                        @if ($item->components->count() > 4)…@endif
                                    </div>
                                </td>
                                <td>{{ \App\Support\Money::format($item->gross_poisha) }}</td>
                                <td>{{ \App\Support\Money::format($item->deduction_poisha) }}</td>
                                <td class="fw-semibold">{{ \App\Support\Money::format($item->net_poisha) }}</td>
                                <td><span class="badge bg-{{ $item->status === 'paid' ? 'success' : 'info text-dark' }}">{{ $item->status }}</span></td>
                                <td class="small">
                                    @php($pay = $item->salaryPayments->sortByDesc('paid_on')->first())
                                    @if ($pay)
                                        {{ $pay->paid_on ?? '—' }}{{ $pay->method ? ' · '.$pay->method->name_en : '' }}
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if ($emp['documents']->isNotEmpty())
            <h6 class="text-muted mt-3">{{ __('portal.self.documents') }}</h6>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <tbody>
                        @foreach ($emp['documents'] as $doc)
                            <tr>
                                <td>{{ $doc->title ?? $doc->doc_type }}</td>
                                <td>{{ $doc->file?->original_name ?? '—' }}</td>
                                <td>{{ $doc->expires_on?->toDateString() ?? '—' }}</td>
                                <td class="text-end">
                                    @if ($doc->file)
                                        <a href="{{ route('self.documents.employee.download', $doc) }}" class="btn btn-sm btn-outline-secondary">{{ __('portal.self.download') }}</a>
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
