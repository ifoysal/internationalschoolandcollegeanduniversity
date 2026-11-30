@extends('layouts.public')

@section('title', __('site.pages.about.title').' — '.($institution?->name_en ?? config('app.name')))

@section('meta_description', __('site.pages.about.mission'))

@section('content')
@php $bn = app()->getLocale() === 'bn'; @endphp
<section class="site-page-hero">
    <div class="container">
        <div class="site-breadcrumb mb-2"><a href="{{ route('public.home') }}">{{ __('site.pages.home') }}</a> / {{ __('site.pages.about.title') }}</div>
        <h1>{{ __('site.pages.about.title') }} {{ $institution?->name_en ?? '' }}</h1>
        @if ($institution?->name_bn)<p class="mb-0 opacity-75">{{ $institution->name_bn }}</p>@endif
    </div>
</section>

<section class="site-section">
    <div class="container">
        <div class="row g-5">
            <div class="col-lg-8">
                <h2 class="site-heading">{{ __('site.pages.about.who_we_are') }}</h2>
                <p>
                    {{ $institution?->name_en ?? config('app.name') }} {{ __('site.pages.about.who_text') }}
                </p>
                <p class="text-muted">{{ __('site.pages.about.mission') }}</p>

                <h3 class="h5 fw-bold mt-5 mb-3" style="color:var(--site-navy)">{{ __('site.pages.about.levels') }}</h3>
                <div class="row g-3">
                    @foreach ($levels as $level)
                        <div class="col-sm-6 col-md-4">
                            <a href="{{ route('public.programs.index', ['level' => $level->id]) }}" class="text-decoration-none">
                                <div class="contact-tile h-100" style="transition:transform .15s ease, box-shadow .15s ease">
                                    <div class="fw-semibold" style="color:var(--site-navy)">{{ $bn && $level->name_bn ? $level->name_bn : $level->name_en }}</div>
                                    <div class="small text-muted">{{ ucfirst(str_replace('_', ' ', $level->category)) }}</div>
                                </div>
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="col-lg-4">
                <div class="contact-tile mb-3">
                    <h6 class="fw-bold mb-3">{{ __('site.pages.about.details') }}</h6>
                    <ul class="list-unstyled small mb-0">
                        @if ($institution?->name_bn)<li class="mb-2"><strong>{{ __('site.pages.about.bn_name') }}:</strong> {{ $institution->name_bn }}</li>@endif
                        @if ($institution?->eiin)<li class="mb-2"><strong>{{ __('site.pages.about.eiin') }}:</strong> {{ $institution->eiin }}</li>@endif
                        @if ($institution?->registration_no)<li class="mb-2"><strong>{{ __('site.pages.about.reg_no') }}:</strong> {{ $institution->registration_no }}</li>@endif
                        <li><strong>{{ __('site.pages.about.status') }}:</strong> <span class="text-success fw-semibold">{{ ucfirst($institution?->status ?? 'active') }}</span></li>
                    </ul>
                </div>
                <div class="contact-tile">
                    <h6 class="fw-bold mb-3">{{ __('site.pages.about.campuses') }}</h6>
                    <ul class="list-unstyled small mb-0">
                        @forelse ($campuses as $campus)
                            <li class="mb-2">
                                <a href="{{ route('public.campuses.show', $campus) }}" class="fw-semibold text-decoration-none">{{ $bn && $campus->name_bn ? $campus->name_bn : $campus->name_en }}</a><br>
                                <span class="text-muted">{{ $campus->address ?? '' }} {{ $campus->phone ? '· '.$campus->phone : '' }}</span>
                            </li>
                        @empty
                            <li class="text-muted">{{ __('site.pages.about.campus_soon') }}</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

@if (isset($leadership) && $leadership->isNotEmpty())
<section class="site-section site-section-alt">
    <div class="container">
        <div class="text-center mb-4">
            <span class="section-eyebrow">{{ __('site.nav.about') }}</span>
            <h2 class="site-heading center mb-0">{{ __('site.pages.about.leadership') }}</h2>
        </div>
        <div class="row g-4">
            @foreach ($leadership as $person)
                @php $msg = $bn && $person->message_bn ? $person->message_bn : $person->message_en; @endphp
                @php $intro = $bn && $person->intro_bn ? $person->intro_bn : $person->intro_en; @endphp
                <div class="col-md-6">
                    <div class="site-card h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center gap-3 mb-3">
                                @if ($person->photo)
                                    <img src="{{ route('public.media.show', $person->photo) }}" alt="{{ $person->person_name }}" class="rounded-circle" width="64" height="64" style="object-fit:cover">
                                @endif
                                <div>
                                    <div class="fw-bold">{{ $person->person_name }}</div>
                                    <div class="text-muted small">{{ $bn && $person->designation_bn ? $person->designation_bn : $person->designation_en }}</div>
                                </div>
                            </div>
                            @if ($intro)<p class="text-muted small mb-2">{{ $intro }}</p>@endif
                            @if ($msg)<div class="small" style="font-size:.9rem">{!! nl2br(e(Str::limit($msg, 400))) !!}</div>@endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif
@endsection
