@php($lib = $lib ?? [])
@if (($lib['issues'] ?? collect())->isNotEmpty() || ($lib['reservations'] ?? collect())->isNotEmpty() || ($lib['fines'] ?? collect())->isNotEmpty())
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
