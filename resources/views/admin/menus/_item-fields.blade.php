@php $prefix = 'item'; @endphp
<div class="col-md-2">
    <label class="form-label">Order</label>
    <input type="number" class="form-control" name="sort_order" value="{{ old('sort_order', $item?->sort_order ?? 0) }}" min="0">
</div>
<div class="col-md-2">
    <label class="form-label">Parent</label>
    <select class="form-select" name="parent_id">
        <option value="">— Top level —</option>
        @foreach ($menu->items->whereNull('parent_id') as $parent)
            @if (! $item || $parent->id !== $item->id)
                <option value="{{ $parent->id }}" @selected(old('parent_id', $item?->parent_id) === $parent->id)>{{ $parent->label_en }}</option>
            @endif
        @endforeach
    </select>
</div>
<div class="col-md-2">
    <label class="form-label">Label (EN) *</label>
    <input type="text" class="form-control" name="label_en" value="{{ old('label_en', $item?->label_en) }}" required>
</div>
<div class="col-md-2">
    <label class="form-label">Label (BN)</label>
    <input type="text" class="form-control" name="label_bn" value="{{ old('label_bn', $item?->label_bn) }}">
</div>
<div class="col-md-2">
    <label class="form-label">Link type *</label>
    <select class="form-select" name="link_type" required>
        @foreach (['route' => 'Route', 'url' => 'URL', 'page' => 'CMS page'] as $v => $l)
            <option value="{{ $v }}" @selected(old('link_type', $item?->link_type ?? 'route') === $v)>{{ $l }}</option>
        @endforeach
    </select>
</div>
<div class="col-md-2">
    <label class="form-label">Route name</label>
    <select class="form-select" name="route_name">
        <option value="">—</option>
        @foreach ($routes as $r)
            <option value="{{ $r }}" @selected(old('route_name', $item?->route_name) === $r)>{{ $r }}</option>
                        @endforeach
    </select>
</div>
<div class="col-md-3">
    <label class="form-label">URL (path or https://)</label>
    <input type="text" class="form-control" name="url" value="{{ old('url', $item?->url) }}">
</div>
<div class="col-md-3">
    <label class="form-label">CMS page</label>
    <select class="form-select" name="cms_page_id">
        <option value="">—</option>
        @foreach ($pages as $p)
            <option value="{{ $p->id }}" @selected(old('cms_page_id', $item?->cms_page_id) === $p->id)>{{ $p->title_en }}</option>
        @endforeach
    </select>
</div>
<div class="col-md-2">
    <label class="form-label">Target</label>
    <select class="form-select" name="target">
        <option value="_self" @selected(old('target', $item?->target ?? '_self') === '_self')>Same tab</option>
        <option value="_blank" @selected(old('target', $item?->target) === '_blank')>New tab</option>
    </select>
</div>
<div class="col-md-2">
    <label class="form-label">Visible from</label>
    <input type="datetime-local" class="form-control" name="starts_at" value="{{ old('starts_at', $item?->starts_at?->format('Y-m-d\TH:i')) }}">
</div>
<div class="col-md-2">
    <label class="form-label">Visible until</label>
    <input type="datetime-local" class="form-control" name="ends_at" value="{{ old('ends_at', $item?->ends_at?->format('Y-m-d\TH:i')) }}">
</div>
<div class="col-md-2 d-flex align-items-end">
    <div class="form-check">
        <input class="form-check-input" type="checkbox" name="is_visible" value="1" id="vis-{{ $item?->id ?? 'new' }}" @checked(old('is_visible', $item?->is_visible ?? true))>
        <label class="form-check-label" for="vis-{{ $item?->id ?? 'new' }}">Visible</label>
    </div>
</div>
