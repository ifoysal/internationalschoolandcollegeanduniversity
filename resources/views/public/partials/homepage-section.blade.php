@php
    $isBn = app()->getLocale() === 'bn';
    $pick = fn ($en, $bn) => $isBn && $bn ? $bn : $en;
    $sectionTitle = $pick($section->title_en, $section->title_bn);
    $sectionSub = $pick($section->subtitle_en, $section->subtitle_bn);
    $sectionBody = $pick($section->body_en, $section->body_bn);
    $ctaLabel = $pick($section->cta_label_en, $section->cta_label_bn);
    $altText = $pick($section->image?->alt_en, $section->image?->alt_bn) ?? $sectionTitle;
    $mediaUrl = $section->image ? route('public.media.show', $section->image) : null;
@endphp

@switch($section->type)
    @case('rich_text')
        <section class="site-section">
            <div class="container" style="max-width: 900px;">
                @if ($sectionTitle)<h2 class="site-heading {{ $sectionSub ? '' : 'center' }}">{{ $sectionTitle }}</h2>@endif
                @if ($sectionSub)<p class="text-muted text-center mb-4">{{ $sectionSub }}</p>@endif
                <div class="cms-body">{!! nl2br(e($sectionBody ?? '')) !!}</div>
            </div>
        </section>
        @break

    @case('programs')
        <section class="site-section site-section-alt">
            <div class="container">
                <h2 class="site-heading center">{{ $sectionTitle ?? __('site.home.programs_title') }}</h2>
                @if ($sectionSub)<p class="text-muted text-center mb-4">{{ $sectionSub }}</p>@endif
                <div class="row g-4">
                    @foreach ($programs as $program)
                        <div class="col-md-6 col-lg-3">
                            <a href="{{ route('public.programs.show', $program) }}" class="text-decoration-none">
                                <div class="site-card"><div class="card-body">
                                    <div class="small text-uppercase fw-semibold mb-1" style="color: var(--site-teal);">{{ $program->educationLevel?->name_en }}</div>
                                    <h6 class="site-card-title mb-1">{{ $pick($program->name_en, $program->name_bn) }}</h6>
                                    <div class="small text-muted mt-2">
                                        @if ($program->duration_terms){{ $program->duration_terms }} {{ __('site.programs.terms') }}@endif
                                        @if ($program->total_credits) · {{ $program->total_credits }} {{ __('site.programs.credits') }}@endif
                                    </div>
                                </div></div>
                            </a>
                        </div>
                    @endforeach
                </div>
                <div class="text-center mt-4">
                    <a href="{{ route('public.programs.index') }}" class="btn btn-outline-success">{{ __('site.common.view_all') }}</a>
                </div>
            </div>
        </section>
        @break

    @case('levels')
        <section class="site-section">
            <div class="container">
                <h2 class="site-heading center">{{ $sectionTitle ?? __('site.nav.academics') }}</h2>
                @if ($sectionSub)<p class="text-muted text-center mb-4">{{ $sectionSub }}</p>@endif
                <div class="row g-3 justify-content-center">
                    @foreach ($levels as $level)
                        <div class="col-6 col-md-4 col-lg-2 text-center">
                            <a href="{{ route('public.programs.index') }}" class="level-chip d-block py-2">{{ $pick($level->name_en, $level->name_bn) }}</a>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
        @break

    @case('campuses')
        <section class="site-section site-section-alt">
            <div class="container">
                <h2 class="site-heading center">{{ $sectionTitle ?? __('site.nav.campuses') }}</h2>
                @if ($sectionSub)<p class="text-muted text-center mb-4">{{ $sectionSub }}</p>@endif
                <div class="row g-4">
                    @foreach ($campuses as $campus)
                        <div class="col-md-6 col-lg-4">
                            <a href="{{ route('public.campuses.show', $campus) }}" class="text-decoration-none">
                                <div class="site-card"><div class="card-body">
                                    <h6 class="site-card-title mb-1">{{ $pick($campus->name_en, $campus->name_bn) }}</h6>
                                    <div class="small text-muted">{{ $campus->programs_count }} {{ __('site.home.stats_programs') }}</div>
                                </div></div>
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
        @break

    @case('announcements')
        <section class="site-section">
            <div class="container">
                <h2 class="site-heading">{{ $sectionTitle ?? __('site.home.notices_title') }}</h2>
                @forelse ($announcements as $item)
                    <div class="notice-item">
                        <div class="notice-date">
                            <div class="d">{{ $item->published_at?->format('d') }}</div>
                            <div class="m">{{ $item->published_at?->format('M Y') }}</div>
                        </div>
                        <div>
                            <a href="{{ route('public.announcements.show', $item) }}" class="site-card-title text-decoration-none">
                                {{ $pick($item->title, $item->title_bn) }}
                            </a>
                            <div class="mt-1"><span class="type-badge bg-success-subtle text-success">{{ __("site.types.".$item->type) }}</span></div>
                        </div>
                    </div>
                @empty
                    <p class="text-muted">{{ __('site.common.no_results') }}</p>
                @endforelse
            </div>
        </section>
        @break

    @case('events')
        <section class="site-section site-section-alt">
            <div class="container">
                <h2 class="site-heading center">{{ $sectionTitle ?? __('site.home.calendar_title') }}</h2>
                <div class="row justify-content-center">
                    <div class="col-lg-7">
                        @forelse ($events as $event)
                            <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                                <div>
                                    <div class="fw-semibold">{{ $event->title }}</div>
                                    <div class="small text-muted">{{ $event->starts_on->format('d M Y') }}</div>
                                </div>
                                <span class="type-badge bg-warning-subtle text-dark">{{ ucfirst(str_replace('_', ' ', $event->type)) }}</span>
                            </div>
                        @empty
                            <p class="text-muted text-center">{{ __('site.common.no_results') }}</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </section>
        @break

    @case('stats')
        <section class="site-stats">
            <div class="container">
                <div class="row">
                    <div class="col-6 col-md-3"><div class="site-stat"><div class="num">{{ $stats['campuses'] }}</div><div class="lbl">{{ __('site.home.stats_campuses') }}</div></div></div>
                    <div class="col-6 col-md-3"><div class="site-stat"><div class="num">{{ $stats['programs'] }}</div><div class="lbl">{{ __('site.home.stats_programs') }}</div></div></div>
                    <div class="col-6 col-md-3"><div class="site-stat"><div class="num">{{ $stats['subjects'] }}</div><div class="lbl">{{ __('site.home.stats_subjects') }}</div></div></div>
                    <div class="col-6 col-md-3"><div class="site-stat"><div class="num">{{ $stats['levels'] }}</div><div class="lbl">{{ __('site.home.stats_levels') }}</div></div></div>
                </div>
            </div>
        </section>
        @break

    @case('cta')
        <section class="site-section site-section-alt text-center">
            <div class="container">
                @if ($sectionTitle)<h2 class="site-heading center">{{ $sectionTitle }}</h2>@endif
                @if ($sectionSub || $sectionBody)<p class="text-muted mb-4">{{ $sectionSub ?? $sectionBody }}</p>@endif
                @if ($section->cta_url)
                    <a href="{{ $section->cta_url }}" class="btn btn-site-gold btn-lg px-4">{{ $ctaLabel ?? __('site.common.apply_now') }}</a>
                @endif
            </div>
        </section>
        @break

    @case('hero')
        <section class="site-hero site-hero-xl {{ $mediaUrl ? 'site-hero-image' : '' }}" @if ($mediaUrl) style="background-image: linear-gradient(115deg, rgba(16,43,70,0.88), rgba(20,125,131,0.78)), url('{{ $mediaUrl }}');" @endif>
            <div class="container">
                @if ($sectionTitle)<h1 class="display-4 mb-3 fw-bold">{{ $sectionTitle }}</h1>@endif
                @if ($sectionSub)<p class="lead mb-4" style="max-width: 620px;">{{ $sectionSub }}</p>@endif
                <div class="d-flex flex-wrap gap-2">
                    @if ($section->cta_url)
                        <a href="{{ $section->cta_url }}" class="btn btn-site-gold btn-lg px-4">{{ $ctaLabel ?? __('site.common.apply_now') }}</a>
                    @else
                        <a href="{{ route('public.programs.index') }}" class="btn btn-site-gold btn-lg px-4">{{ __('site.common.explore_programs') }}</a>
                    @endif
                    <a href="{{ route('public.admissions.inquire') }}" class="btn btn-outline-light btn-lg px-4">{{ __('site.common.request_info') }}</a>
                </div>
            </div>
            <div class="hero-wave" aria-hidden="true"></div>
        </section>
        @break

    @case('testimonials')
        @if (isset($testimonials) && $testimonials->isNotEmpty())
        <section class="site-section site-section-alt">
            <div class="container">
                @if ($sectionTitle)<h2 class="site-heading center">{{ $sectionTitle }}</h2>@endif
                @if ($sectionSub)<p class="text-muted text-center mb-4">{{ $sectionSub }}</p>@endif
                <div class="row g-4">
                    @foreach ($testimonials as $t)
                        <div class="col-md-6 col-lg-4">
                            <div class="site-card h-100">
                                <div class="card-body">
                                    <div class="mb-3" style="color:var(--site-gold);font-size:1.4rem">&#8220;</div>
                                    <p class="mb-3">{{ $pick($t->quote_en, $t->quote_bn) }}</p>
                                    <div class="d-flex align-items-center gap-2">
                                        @if ($t->photo)
                                            <img src="{{ route('public.media.show', $t->photo) }}" alt="" class="rounded-circle" width="40" height="40" style="object-fit:cover">
                                        @endif
                                        <div>
                                            <div class="fw-semibold small">{{ $t->person_name }}</div>
                                            <div class="text-muted" style="font-size:.75rem">{{ $t->role }}@if($t->is_verified) · &#10003; {{ __('site.common.verified') }}@endif</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
        @endif
        @break

    @case('image_text')
        @if ($mediaUrl)
        <section class="site-section">
            <div class="container">
                <div class="row align-items-center g-4">
                    <div class="col-lg-6">
                        @if ($sectionTitle)<h2 class="site-heading">{{ $sectionTitle }}</h2>@endif
                        <div class="cms-body">{!! nl2br(e($sectionBody ?? '')) !!}</div>
                        @if ($section->cta_url)<a href="{{ $section->cta_url }}" class="btn btn-site-teal mt-3">{{ $ctaLabel ?? __('site.common.learn_more') }}</a>@endif
                    </div>
                    <div class="col-lg-6">
                        <img src="{{ $mediaUrl }}" alt="{{ $altText }}" class="img-fluid rounded" loading="lazy">
                    </div>
                </div>
            </div>
        </section>
        @endif
        @break
@endswitch
