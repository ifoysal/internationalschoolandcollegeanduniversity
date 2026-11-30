@extends('layouts.public')

@section('title', 'About Us — '.($institution?->name_en ?? config('app.name')))

@section('content')
<section class="site-page-hero">
    <div class="container">
        <div class="site-breadcrumb mb-2"><a href="{{ route('public.home') }}">Home</a> / About Us</div>
        <h1>About {{ $institution?->name_en ?? 'Our Institution' }}</h1>
        @if ($institution?->name_bn)<p class="mb-0 opacity-75">{{ $institution->name_bn }}</p>@endif
    </div>
</section>

<section class="site-section">
    <div class="container">
        <div class="row g-5">
            <div class="col-lg-8">
                <h2 class="site-heading">Who We Are</h2>
                <p>
                    {{ $institution?->name_en ?? config('app.name') }} is a multi-campus educational
                    institution serving students from early years through university level.
                    We offer programs under the Bangladesh National Curriculum (NCTB),
                    Cambridge International, Pearson Edexcel, International Baccalaureate (IB),
                    and university credit-based curricula.
                </p>
                <p class="text-muted">
                    Our mission is to provide accessible, quality education with modern
                    teaching methods, safe campuses, and transparent institutional management.
                </p>

                <h3 class="h5 fw-bold mt-5 mb-3" style="color:var(--site-navy)">Education Levels We Serve</h3>
                <div class="row g-3">
                    @foreach ($levels as $level)
                        <div class="col-sm-6 col-md-4">
                            <div class="contact-tile">
                                <div class="fw-semibold">{{ $level->name_en }}</div>
                                <div class="small text-muted">{{ ucfirst(str_replace('_', ' ', $level->category)) }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="col-lg-4">
                <div class="contact-tile mb-3">
                    <h6 class="fw-bold mb-3">Institution Details</h6>
                    <ul class="list-unstyled small mb-0">
                        @if ($institution?->name_bn)<li class="mb-2"><strong>বাংলা নাম:</strong> {{ $institution->name_bn }}</li>@endif
                        @if ($institution?->eiin)<li class="mb-2"><strong>EIIN:</strong> {{ $institution->eiin }}</li>@endif
                        @if ($institution?->registration_no)<li class="mb-2"><strong>Registration No:</strong> {{ $institution->registration_no }}</li>@endif
                        <li><strong>Status:</strong> <span class="text-success fw-semibold">{{ ucfirst($institution?->status ?? 'active') }}</span></li>
                    </ul>
                </div>
                <div class="contact-tile">
                    <h6 class="fw-bold mb-3">Our Campuses</h6>
                    <ul class="list-unstyled small mb-0">
                        @forelse ($campuses as $campus)
                            <li class="mb-2">
                                <strong>{{ $campus->name_en }}</strong><br>
                                <span class="text-muted">{{ $campus->address ?? '' }} {{ $campus->phone ? '· '.$campus->phone : '' }}</span>
                            </li>
                        @empty
                            <li class="text-muted">Campus details coming soon.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
