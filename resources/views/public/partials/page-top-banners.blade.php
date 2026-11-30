@php
    $pageTopBanners = \App\Models\CmsBanner::with(['desktopImage'])
        ->where('placement', 'page_top')
        ->where('is_visible', true)
        ->whereNull('campus_id')
        ->whereNull('education_level_id')
        ->orderBy('sort_order')
        ->get()
        ->filter->isCurrentlyVisible();
    $bn = app()->getLocale() === 'bn';
@endphp
@if ($pageTopBanners->isNotEmpty())
    @foreach ($pageTopBanners as $banner)
        @php
            $bTitle = $bn && $banner->title_bn ? $banner->title_bn : $banner->title_en;
            $bSub = $bn && $banner->subtitle_bn ? $banner->subtitle_bn : $banner->subtitle_en;
            $bLabel = $banner->cta_url ? ($bn && $banner->cta_label_bn ? $banner->cta_label_bn : $banner->cta_label_en) : null;
        @endphp
        <section class="site-banner" style="background:var(--site-navy);color:#fff">
            <div class="container d-flex flex-wrap align-items-center justify-content-between gap-3 py-3">
                <div>
                    @if ($bTitle)<div class="fw-bold">{{ $bTitle }}</div>@endif
                    @if ($bSub)<div class="small opacity-75">{{ $bSub }}</div>@endif
                </div>
                @if ($banner->cta_url)
                    <a href="{{ $banner->cta_url }}" class="btn btn-site-gold btn-sm">{{ $bLabel ?? __('site.common.learn_more') }}</a>
                @endif
            </div>
        </section>
    @endforeach
@endif
