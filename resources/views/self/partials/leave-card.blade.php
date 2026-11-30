@if (($leave ?? collect())->isNotEmpty() || ($canApply ?? false))
    <h2 class="h6 text-muted text-uppercase mb-3">{{ __('portal.self.leave') }}</h2>

    @if (($leave ?? collect())->isNotEmpty())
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
                        @foreach ($leave as $application)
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

    @if ($canApply ?? false)
        <div class="card erp-card">
            <div class="card-body">
                <h6 class="mb-3">{{ __('portal.self.apply_leave') }}</h6>
                <form method="POST" action="{{ route($leaveRoute ?? 'self.leave.store') }}">
                    @csrf
                    <div class="row g-2">
                        <div class="col-md-4">
                            <select name="leave_type_id" class="form-select form-select-sm" required>
                                <option value="">{{ __('portal.self.leave_type') }}</option>
                                @foreach ($leaveTypes as $type)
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
