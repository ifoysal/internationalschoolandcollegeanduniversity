@extends('layouts.app')

@section('title', __('portal.self.title').' — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h4 mb-1">{{ __('portal.self.title') }}</h1>
        <p class="text-muted mb-0">
            {{ __('portal.self.welcome') }}, {{ $user->profile?->full_name_en ?? $user->email ?? $user->phone }}.
        </p>
    </div>
</div>

@php
    $hasIdentity = $data['students']->isNotEmpty() || $data['children']->isNotEmpty()
        || $data['employee'] !== null || $data['leave']->isNotEmpty()
        || $data['library']['issues']->isNotEmpty() || $data['library']['reservations']->isNotEmpty()
        || $data['library']['fines']->isNotEmpty() || $data['notices']->isNotEmpty();
    $unreadNotices = $data['notices']->whereNull('read_at')->count();
    $bnLocale = app()->getLocale() === 'bn';
@endphp

@if (! $hasIdentity)
    <div class="card erp-card">
        <div class="card-body text-center py-5">
            <p class="text-muted mb-0">{{ __('portal.self.empty') }}</p>
        </div>
    </div>
@else
    @if ($data['notices']->isNotEmpty())
        <div class="card erp-card mb-4">
            <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
                <span class="fw-semibold">
                    {{ __('portal.self.notices') }}
                    @if ($unreadNotices > 0)
                        <span class="badge bg-danger ms-1">{{ $unreadNotices }} {{ __('portal.self.unread') }}</span>
                    @endif
                </span>
                @if ($unreadNotices > 0)
                    <form method="POST" action="{{ route('self.notices.read') }}">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-secondary">{{ __('portal.self.mark_all_read') }}</button>
                    </form>
                @endif
            </div>
            <ul class="list-group list-group-flush">
                @foreach ($data['notices'] as $recipient)
                    @php($notice = $recipient->notice)
                    <li class="list-group-item {{ $recipient->read_at ? '' : 'bg-light' }}">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div>
                                <div class="fw-semibold {{ $recipient->read_at ? '' : 'text-dark' }}">
                                    {{ $bnLocale && $notice->title_bn ? $notice->title_bn : $notice->title }}
                                    @if (! $recipient->read_at)<span class="badge bg-primary ms-1" style="font-size:.65rem">{{ __('portal.self.new') }}</span>@endif
                                </div>
                                @if ($notice->body)
                                    <div class="small text-muted">{{ \Illuminate\Support\Str::limit(strip_tags($notice->body), 140) }}</div>
                                @endif
                                <div class="small text-muted mt-1">
                                    {{ $notice->published_at?->format('d M Y') }}
                                    @if ($notice->campus) · {{ $bnLocale && $notice->campus->name_bn ? $notice->campus->name_bn : $notice->campus->name_en }}@endif
                                </div>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($data['students']->isNotEmpty())
        <h2 class="h6 text-muted text-uppercase mb-3">{{ __('portal.self.my_academics') }}</h2>
        @foreach ($data['students'] as $card)
            @include('self.partials.student-card', ['card' => $card])
        @endforeach
    @endif

    @if ($data['children']->isNotEmpty())
        <h2 class="h6 text-muted text-uppercase mb-3">{{ __('portal.self.my_children') }}</h2>
        @foreach ($data['children'] as $card)
            @include('self.partials.student-card', ['card' => $card])
        @endforeach
    @endif

    @if ($data['employee'] !== null)
        @php($emp = $data['employee'])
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
    @endif

    @php($lib = $data['library'])
    @if ($lib['issues']->isNotEmpty() || $lib['reservations']->isNotEmpty() || $lib['fines']->isNotEmpty())
        <h2 class="h6 text-muted text-uppercase mb-3">{{ __('portal.self.library') }}</h2>
        <div class="card erp-card mb-4">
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
                        @foreach ($lib['issues'] as $issue)
                            <tr>
                                <td>{{ $issue->copy?->book?->title_en ?? '—' }}</td>
                                <td>{{ $issue->due_at?->format('d M Y') }}</td>
                                <td><span class="badge {{ $issue->isOverdue() ? 'bg-danger' : 'bg-info text-dark' }}">{{ $issue->isOverdue() ? __('portal.self.overdue') : __('portal.self.issued') }}</span></td>
                            </tr>
                        @endforeach
                        @foreach ($lib['reservations'] as $reservation)
                            <tr>
                                <td>{{ $reservation->book?->title_en ?? '—' }}</td>
                                <td>{{ $reservation->expires_at?->format('d M Y') ?? '—' }}</td>
                                <td><span class="badge bg-secondary">{{ __('portal.self.reserved') }}</span></td>
                            </tr>
                        @endforeach
                        @foreach ($lib['fines'] as $fine)
                            <tr>
                                <td>{{ __('portal.self.library_fine') }}</td>
                                <td>—</td>
                                <td><span class="badge bg-warning text-dark">{{ \App\Support\Money::format($fine->amount_poisha) }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if ($data['leave']->isNotEmpty() || ($data['employee'] !== null && auth()->user()->hasPermission('leave.apply') && $data['employee']['leaveTypes']->isNotEmpty()))
        <h2 class="h6 text-muted text-uppercase mb-3">{{ __('portal.self.leave') }}</h2>

        @if ($data['leave']->isNotEmpty())
            <div class="card erp-card mb-4">
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th>{{ __('portal.self.leave_type') }}</th>
                                <th>{{ __('portal.self.from') }}</th>
                                <th>{{ __('portal.self.to') }}</th>
                                <th>{{ __('portal.self.status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($data['leave'] as $application)
                                <tr>
                                    <td>{{ $application->leaveType?->name_en ?? '—' }}</td>
                                    <td>{{ $application->from_date?->format('d M Y') }}</td>
                                    <td>{{ $application->to_date?->format('d M Y') }}</td>
                                    <td><span class="badge bg-secondary">{{ $application->status }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        @if ($data['employee'] !== null && auth()->user()->hasPermission('leave.apply') && $data['employee']['leaveTypes']->isNotEmpty())
            <div class="card erp-card">
                <div class="card-body">
                    <h6 class="mb-3">{{ __('portal.self.apply_leave') }}</h6>
                    <form method="POST" action="{{ route('self.leave.store') }}">
                        @csrf
                        <div class="row g-2">
                            <div class="col-md-4">
                                <select name="leave_type_id" class="form-select form-select-sm" required>
                                    <option value="">{{ __('portal.self.leave_type') }}</option>
                                    @foreach ($data['employee']['leaveTypes'] as $type)
                                        <option value="{{ $type->id }}">{{ $type->name_en }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3"><input type="date" name="from_date" class="form-control form-control-sm" required></div>
                            <div class="col-md-3"><input type="date" name="to_date" class="form-control form-control-sm" required></div>
                            <div class="col-md-2"><button class="btn btn-sm btn-primary w-100" style="background:var(--erp-teal);border-color:var(--erp-teal)">{{ __('portal.self.submit') }}</button></div>
                            <div class="col-12"><input type="text" name="reason" class="form-control form-control-sm" placeholder="{{ __('portal.self.reason') }}"></div>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    @endif
@endif
@endsection
