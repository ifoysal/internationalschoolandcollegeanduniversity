@php $t = $template ?? null; @endphp
<div class="mb-2">
    <label class="form-label small">{{ __('portal.sms.template_name') }}</label>
    <input type="text" name="name" class="form-control form-control-sm" required maxlength="120" value="{{ old('name', $t?->name) }}">
</div>
<div class="mb-2">
    <label class="form-label small">{{ __('portal.sms.message') }}</label>
    <textarea name="body" class="form-control form-control-sm" rows="3" required maxlength="1000">{{ old('body', $t?->body) }}</textarea>
</div>
<div class="row g-2 mb-2">
    <div class="col-6">
        <label class="form-label small">{{ __('portal.sms.purpose') }}</label>
        <select name="purpose" class="form-select form-select-sm">
            <option value="promotional" @selected(old('purpose', $t?->purpose ?? 'promotional')==='promotional')>{{ __('portal.sms.promo') }}</option>
            <option value="transactional" @selected(old('purpose', $t?->purpose)==='transactional')>{{ __('portal.sms.transactional') }}</option>
        </select>
    </div>
    <div class="col-6 d-flex align-items-end">
        <div class="form-check">
            <input type="checkbox" name="is_active" value="1" class="form-check-input" @checked(old('is_active', $t?->is_active ?? true))>
            <label class="form-check-label small">{{ __('portal.sms.active') }}</label>
        </div>
    </div>
</div>
