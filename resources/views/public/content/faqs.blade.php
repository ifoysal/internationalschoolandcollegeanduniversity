@extends('layouts.public')

@section('title', __('site.detail.faqs_title').' — '.($institution?->name_en ?? config('app.name')))
@section('meta_description', __('site.detail.faqs_subtitle'))

@push('jsonld')
@if($allFaqs->isNotEmpty())
<script type="application/ld+json">{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'FAQPage',
    'mainEntity' => $allFaqs->map(fn ($f) => [
        '@type' => 'Question',
        'name' => app()->getLocale() === 'bn' && $f->question_bn ? $f->question_bn : $f->question_en,
        'acceptedAnswer' => [
            '@type' => 'Answer',
            'text' => strip_tags(app()->getLocale() === 'bn' && $f->answer_bn ? $f->answer_bn : $f->answer_en),
        ],
    ])->values()->all(),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endif
@endpush

@section('content')
<section class="site-page-hero">
    <div class="container">
        <div class="site-breadcrumb mb-2"><a href="{{ route('public.home') }}">{{ __('site.detail.home') }}</a> / {{ __('site.detail.faqs') }}</div>
        <h1>{{ __('site.detail.faqs_title') }}</h1>
        <p class="mb-0 opacity-75">{{ __('site.detail.faqs_subtitle') }}</p>
    </div>
</section>

<section class="site-section">
    <div class="container" style="max-width: 860px">
        @forelse ($groups as $scope => $faqs)
            <h2 class="h5 fw-bold mt-4 mb-3" style="color:var(--site-navy)">{{ ucfirst(str_replace('_', ' ', $scope)) }}</h2>
            <div class="accordion mb-4" id="faq-{{ $scope }}">
                @foreach ($faqs as $i => $faq)
                    @php $q = app()->getLocale() === 'bn' && $faq->question_bn ? $faq->question_bn : $faq->question_en; @endphp
                    @php $a = app()->getLocale() === 'bn' && $faq->answer_bn ? $faq->answer_bn : $faq->answer_en; @endphp
                    <div class="accordion-item">
                        <h3 class="accordion-header">
                            <button class="accordion-button {{ $i > 0 ? 'collapsed' : '' }}" type="button"
                                    data-bs-toggle="collapse" data-bs-target="#faq-{{ $scope }}-{{ $faq->id }}">
                                {{ $q }}
                            </button>
                        </h3>
                        <div id="faq-{{ $scope }}-{{ $faq->id }}" class="accordion-collapse collapse {{ $i === 0 ? 'show' : '' }}"
                             data-bs-parent="#faq-{{ $scope }}">
                            <div class="accordion-body">{!! nl2br(e($a)) !!}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        @empty
            <div class="text-center text-muted py-5">{{ __('site.detail.faqs_empty') }}</div>
        @endforelse
    </div>
</section>
@endsection
