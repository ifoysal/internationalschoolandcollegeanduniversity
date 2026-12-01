@extends('layouts.app')

@section('title', __('portal.sms.title').' — '.config('app.name'))

@section('content')
<x-page-header>
    <x-slot name="heading">
        <h1 class="h4 mb-0">{{ __('portal.sms.title') }}</h1>
    </x-slot>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.sms.templates.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('portal.sms.templates_link') }}</a>
        <a href="{{ route('admin.sms.campaigns.index') }}" class="btn btn-sm btn-outline-primary">{{ __('portal.sms.campaigns_link') }}</a>
    </div>
</x-page-header>

@if (session('success'))
    <div class="alert alert-success py-2">{{ session('success') }}</div>
@endif
@if (session('error'))
    <div class="alert alert-danger py-2">{{ session('error') }}</div>
@endif

<div class="row g-3 mb-4">
    @foreach([
        ['label' => __('portal.sms.stat_today_sent'), 'value' => $stats['today_sent'], 'cls' => 'text-success'],
        ['label' => __('portal.sms.stat_today_failed'), 'value' => $stats['today_failed'], 'cls' => 'text-danger'],
        ['label' => __('portal.sms.stat_queued'), 'value' => $stats['queued'], 'cls' => 'text-warning'],
        ['label' => __('portal.sms.stat_campaigns'), 'value' => $stats['campaigns'], 'cls' => ''],
    ] as $stat)
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm"><div class="card-body py-3">
                <div class="text-muted small text-uppercase">{{ $stat['label'] }}</div>
                <div class="h4 mb-0 {{ $stat['cls'] }}">{{ $stat['value'] }}</div>
            </div></div>
        </div>
    @endforeach
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-transparent fw-semibold">{{ __('portal.sms.providers') }}</div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('portal.sms.col_provider') }}</th>
                            <th>{{ __('portal.sms.col_status') }}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($providers as $p)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $p['label'] }}</div>
                                    <div class="small text-muted">{{ $p['key'] }}</div>
                                </td>
                                <td>
                                    @if($p['active'])<span class="badge bg-primary">{{ __('portal.sms.active_provider') }}</span>@endif
                                    @if($p['configured'])
                                        <span class="badge bg-success">{{ __('portal.sms.configured') }}</span>
                                    @else
                                        <span class="badge bg-danger">{{ __('portal.sms.not_configured') }}</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <small class="text-muted">{{ __('portal.sms.env_hint') }}</small>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-transparent fw-semibold">{{ __('portal.sms.test_send') }}</div>
            <div class="card-body">
                <p class="small text-muted">{{ __('portal.sms.balance') }}: <strong>{{ $balance !== null ? $balance : '—' }}</strong></p>
                <form method="POST" action="{{ route('admin.sms.test') }}">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label small">{{ __('portal.sms.to') }}</label>
                        <input type="text" name="to" class="form-control form-control-sm" placeholder="01XXXXXXXXX" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">{{ __('portal.sms.message') }}</label>
                        <textarea name="message" id="testMessage" class="form-control form-control-sm" rows="3" required maxlength="1000"></textarea>
                        <div class="form-text text-end" id="testSegmentInfo"></div>
                    </div>
                    <button class="btn btn-sm btn-primary">{{ __('portal.sms.send_test') }}</button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-transparent fw-semibold">{{ __('portal.sms.logs') }}</div>
    <div class="card-body p-0">
        <form method="GET" class="d-flex gap-2 p-3 border-bottom">
            <select name="status" class="form-select form-select-sm" style="max-width:160px">
                <option value="">{{ __('portal.sms.all_statuses') }}</option>
                @foreach(['queued','sent','delivered','failed'] as $s)
                    <option value="{{ $s }}" @selected(request('status')===$s)>{{ $s }}</option>
                @endforeach
            </select>
            <select name="purpose" class="form-select form-select-sm" style="max-width:160px">
                <option value="">{{ __('portal.sms.all_purposes') }}</option>
                @foreach(['otp','transactional','promotional'] as $p)
                    <option value="{{ $p }}" @selected(request('purpose')===$p)>{{ $p }}</option>
                @endforeach
            </select>
            <button class="btn btn-sm btn-outline-secondary">Filter</button>
        </form>
        <table class="table table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    <th>{{ __('portal.sms.col_recipient') }}</th>
                    <th>{{ __('portal.sms.col_body') }}</th>
                    <th>{{ __('portal.sms.col_provider') }}</th>
                    <th>{{ __('portal.sms.col_purpose') }}</th>
                    <th>{{ __('portal.sms.col_status') }}</th>
                    <th>{{ __('portal.sms.col_sent') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td class="small font-monospace">{{ $log->recipient }}</td>
                        <td class="small text-break" style="max-width:280px">{{ \Illuminate\Support\Str::limit($log->body, 80) }}</td>
                        <td class="small">{{ $log->provider }}</td>
                        <td><span class="badge bg-light text-dark border">{{ $log->purpose ?? '—' }}</span></td>
                        <td><span class="badge bg-{{ ['sent'=>'success','delivered'=>'success','queued'=>'warning text-dark','failed'=>'danger'][$log->status] ?? 'secondary' }}">{{ $log->status }}</span>
                            @if($log->error)<div class="small text-danger">{{ \Illuminate\Support\Str::limit($log->error, 60) }}</div>@endif</td>
                        <td class="small">{{ $log->sent_at?->format('d M H:i') ?? '—' }}</td>
                    </tr>
                @empty
                    <x-table-empty :colspan="6">
                        {{ __('portal.sms.no_logs') }}
                    </x-table-empty>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($logs->hasPages())
        <div class="card-footer bg-transparent">{{ $logs->links() }}</div>
    @endif
</div>
@endsection

@push('scripts')
<script>
(function () {
    var body = document.getElementById('testMessage');
    var info = document.getElementById('testSegmentInfo');
    var GSM7 = "@£$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !\"#¤%&'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà";
    function isGsm7(s) { for (var i = 0; i < s.length; i++) { if (GSM7.indexOf(s[i]) === -1) return false; } return true; }
    function update() {
        var s = body.value, len = s.length;
        if (!len) { info.textContent = ''; return; }
        var gsm = isGsm7(s), single = gsm ? 160 : 70, concat = gsm ? 153 : 67;
        var n = len <= single ? 1 : Math.ceil(len / concat);
        var left = (n === 1 ? single : n * concat) - len;
        info.textContent = n + ' SMS segment' + (n > 1 ? 's' : '') + ' · ' + (gsm ? 'GSM-7' : 'UCS-2') + ' · ' + left + ' chars left';
    }
    body.addEventListener('input', update);
})();
</script>
@endpush
