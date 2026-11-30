{{-- BreadcrumbList JSON-LD. Expects $crumbs = [['name' => ..., 'url' => ...], ...] (url optional on last item) --}}
@if (!empty($crumbs))
@push('jsonld')
<script type="application/ld+json">{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'BreadcrumbList',
    'itemListElement' => collect($crumbs)->values()->map(fn ($c, $i) => array_filter([
        '@type' => 'ListItem',
        'position' => $i + 1,
        'name' => $c['name'],
        'item' => $c['url'] ?? null,
    ]))->all(),
]) !!}</script>
@endpush
@endif
