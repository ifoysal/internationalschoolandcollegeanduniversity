@extends('layouts.app')

@section('title', __('portal.sms.campaigns_title').' — '.config('app.name'))

@section('content')
<x-page-header>
    <x-slot name="heading">
        <h1 class="h4 mb-0">{{ __('portal.sms.campaigns_title') }}</h1>
    </x-slot>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.sms.templates.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('portal.sms.templates_link') }}</a>
        <a href="{{ route('admin.sms.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('portal.sms.back_to_sms') }}</a>
    </div>
</x-page-header>

@if (session('status'))
    <div class="alert alert-success py-2">{{ session('status') }}</div>
@endif
@if (session('error'))
    <div class="alert alert-danger py-2">{{ session('error') }}</div>
@endif

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-transparent fw-semibold">{{ __('portal.sms.new_campaign') }}</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.sms.campaigns.store') }}" id="campaignForm">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label small">{{ __('portal.sms.campaign_name') }}</label>
                        <input type="text" name="name" class="form-control form-control-sm" required maxlength="160">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">{{ __('portal.sms.template') }}</label>
                        <select name="template_id" class="form-select form-select-sm" id="templateSelect">
                            <option value="">{{ __('portal.sms.no_template') }}</option>
                            @foreach($templates as $t)
                                <option value="{{ $t->id }}" data-body="{{ $t->body }}" data-purpose="{{ $t->purpose }}">{{ $t->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">{{ __('portal.sms.message') }}</label>
                        <textarea name="body" id="campaignBody" class="form-control form-control-sm" rows="4" required maxlength="1000"></textarea>
                        <div class="d-flex justify-content-between">
                            <div class="form-text">{{ __('portal.sms.char_hint') }}</div>
                            <div class="form-text" id="segmentInfo"></div>
                        </div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small">{{ __('portal.sms.audience') }}</label>
                            <select name="audience" class="form-select form-select-sm" id="audienceSelect">
                                @foreach($audiences as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small">{{ __('portal.sms.campus_filter') }}</label>
                            <select name="campus_id" class="form-select form-select-sm" id="campusSelect">
                                <option value="">{{ __('portal.sms.all_campuses') }}</option>
                                @foreach($campuses as $c)
                                    <option value="{{ $c->id }}">{{ $c->name_en }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small">{{ __('portal.sms.purpose') }}</label>
                            <select name="purpose" class="form-select form-select-sm" id="purposeSelect">
                                <option value="promotional">{{ __('portal.sms.promo') }}</option>
                                <option value="transactional">{{ __('portal.sms.transactional') }}</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small">{{ __('portal.sms.sender_id') }}</label>
                            <input type="text" name="sender_id" class="form-control form-control-sm" maxlength="11" placeholder="{{ __('portal.sms.sender_id_hint') }}">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">{{ __('portal.sms.schedule_at') }}</label>
                        <input type="datetime-local" name="scheduled_at" class="form-control form-control-sm">
                        <div class="form-text">{{ __('portal.sms.schedule_hint') }}</div>
                    </div>
                    <div class="d-flex align-items-center gap-3">
                        <button class="btn btn-sm btn-primary">{{ __('portal.sms.send_campaign') }}</button>
                        <span class="small text-muted" id="recipientPreview"></span>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
                <span class="fw-semibold">{{ __('portal.sms.campaigns_title') }}</span>
                <form method="GET" class="d-flex gap-2">
                    <select name="status" class="form-select form-select-sm" style="max-width:150px" onchange="this.form.submit()">
                        <option value="">{{ __('portal.sms.all_statuses') }}</option>
                        @foreach($statuses as $s)
                            <option value="{{ $s }}" @selected(request('status')===$s)>{{ $s }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('portal.sms.col_name') }}</th>
                            <th>{{ __('portal.sms.col_recipients') }}</th>
                            <th>{{ __('portal.sms.col_sent_failed') }}</th>
                            <th>{{ __('portal.sms.col_status') }}</th>
                            <th>{{ __('portal.sms.col_date') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($campaigns as $c)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.sms.campaigns.show', $c) }}" class="fw-semibold text-decoration-none">{{ $c->name }}</a>
                                    <div class="small text-muted">{{ \Illuminate\Support\Str::limit($c->body, 60) }}</div>
                                </td>
                                <td>{{ $c->recipient_count }}</td>
                                <td><span class="text-success">{{ $c->sent_count }}</span> / <span class="text-danger">{{ $c->failed_count }}</span></td>
                                <td>
                                    <span class="badge bg-{{ ['sent'=>'success','sending'=>'warning text-dark','scheduled'=>'info text-dark','partial'=>'warning text-dark','failed'=>'danger','cancelled'=>'secondary'][$c->status] ?? 'secondary' }}">{{ $c->status }}</span>
                                    @if($c->scheduled_at && $c->status === 'scheduled')
                                        <div class="small text-muted">{{ $c->scheduled_at->format('d M H:i') }}</div>
                                    @endif
                                </td>
                                <td class="small">{{ $c->created_at->format('d M Y H:i') }}</td>
                            </tr>
                        @empty
                            <x-table-empty :colspan="5">
                                {{ __('portal.sms.no_campaigns') }}
                            </x-table-empty>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($campaigns->hasPages())
                <div class="card-footer bg-transparent">{{ $campaigns->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var body = document.getElementById('campaignBody');
    var info = document.getElementById('segmentInfo');
    var preview = document.getElementById('recipientPreview');
    var audience = document.getElementById('audienceSelect');
    var campus = document.getElementById('campusSelect');
    var template = document.getElementById('templateSelect');
    var purpose = document.getElementById('purposeSelect');
    var previewUrl = @json(route('admin.sms.campaigns.preview'));
    var previewTimer = null;

    // GSM-7 default alphabet approximation for the live segment counter.
    var GSM7 = "@£$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !\"#¤%&'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà";
    function isGsm7(s) {
        for (var i = 0; i < s.length; i++) {
            if (GSM7.indexOf(s[i]) === -1) return false;
        }
        return true;
    }
    function segments(s) {
        var len = s.length;
        if (len === 0) return { n: 0, left: 160 };
        var gsm = isGsm7(s);
        var single = gsm ? 160 : 70, concat = gsm ? 153 : 67;
        if (len <= single) return { n: 1, left: single - len, enc: gsm ? 'GSM-7' : 'UCS-2' };
        var n = Math.ceil(len / concat);
        return { n: n, left: n * concat - len, enc: gsm ? 'GSM-7' : 'UCS-2' };
    }
    function updateSegments() {
        var r = segments(body.value);
        info.textContent = r.n === 0 ? '' : r.n + ' SMS segment' + (r.n > 1 ? 's' : '') + ' · ' + r.enc + ' · ' + r.left + ' chars left';
    }
    function updatePreview() {
        preview.textContent = @json(__('portal.sms.preview_loading'));
        clearTimeout(previewTimer);
        previewTimer = setTimeout(function () {
            fetch(previewUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json' },
                body: JSON.stringify({ audience: audience.value, campus_id: campus.value || null })
            }).then(function (r) { return r.json(); }).then(function (d) {
                preview.textContent = d.count + ' ' + @json(__('portal.sms.preview_recipients'));
            }).catch(function () { preview.textContent = ''; });
        }, 250);
    }
    body.addEventListener('input', updateSegments);
    audience.addEventListener('change', updatePreview);
    campus.addEventListener('change', updatePreview);
    template.addEventListener('change', function () {
        var opt = template.options[template.selectedIndex];
        if (opt.dataset.body) {
            body.value = opt.dataset.body;
            purpose.value = opt.dataset.purpose || purpose.value;
            updateSegments();
        }
    });
    updateSegments();
    updatePreview();
})();
</script>
@endpush
