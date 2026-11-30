<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('app.name'))</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}">
</head>
<body class="site-body">
    @php
        $siteInstitution = $institution ?? \App\Models\Institution::first();
        $siteCampus = \App\Models\Campus::where('status', 'active')->orderBy('code')->first();
        $siteName = $siteInstitution?->name_en ?? config('app.name');
        $siteNameBn = $siteInstitution?->name_bn;
        $sitePhone = $siteCampus?->phone;
    @endphp

    <div class="site-topbar">
        <div class="container d-flex justify-content-between align-items-center py-1">
            <div class="site-topbar-left">
                @if ($siteNameBn)<span class="me-2">{{ $siteNameBn }}</span>@endif
                <span>{{ $siteName }}</span>
            </div>
            <div class="site-topbar-right">
                @if ($sitePhone)
                    <span class="me-3">&#9742; {{ $sitePhone }}</span>
                @endif
                <a href="{{ route('login') }}" class="text-white text-decoration-none">Staff / Student Login</a>
            </div>
        </div>
    </div>

    <nav class="navbar navbar-expand-lg site-navbar sticky-top">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="{{ route('public.home') }}">
                <span class="site-logo">{{ mb_substr($siteName, 0, 1) }}</span>
                <span class="ms-2">
                    <span class="d-block fw-bold lh-1">{{ $siteName }}</span>
                    @if ($siteNameBn)<small class="text-white-50">{{ $siteNameBn }}</small>@endif
                </span>
            </a>
            <button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#siteNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="siteNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('public.home') ? 'active' : '' }}" href="{{ route('public.home') }}">Home</a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('public.about') ? 'active' : '' }}" href="{{ route('public.about') }}">About Us</a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('public.programs.*') ? 'active' : '' }}" href="{{ route('public.programs.index') }}">Programs</a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('public.campuses.*') ? 'active' : '' }}" href="{{ route('public.campuses.index') }}">Campuses</a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('public.announcements.*') ? 'active' : '' }}" href="{{ route('public.announcements.index') }}">Notices</a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('public.contact*') ? 'active' : '' }}" href="{{ route('public.contact') }}">Contact</a></li>
                    <li class="nav-item ms-lg-2"><a class="btn btn-site-gold btn-sm" href="{{ route('login') }}">Portal Login</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <main>
        @if (session('status'))
            <div class="container mt-3"><div class="alert alert-success">{{ session('status') }}</div></div>
        @endif
        @if ($errors->any())
            <div class="container mt-3"><div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
        @endif
        @yield('content')
    </main>

    <footer class="site-footer mt-5">
        <div class="container py-5">
            <div class="row g-4">
                <div class="col-md-4">
                    <h5 class="fw-bold mb-3">{{ $siteName }}</h5>
                    @if ($siteNameBn)<p class="text-white-50 mb-1">{{ $siteNameBn }}</p>@endif
                    <p class="text-white-50 small mb-0">
                        {{ $siteCampus?->address ?? '' }}
                        @if ($siteCampus?->address && $sitePhone)<br>@endif
                        @if ($sitePhone)&#9742; {{ $sitePhone }}@endif
                    </p>
                </div>
                <div class="col-md-4">
                    <h6 class="fw-bold mb-3">Quick Links</h6>
                    <ul class="list-unstyled small">
                        <li><a href="{{ route('public.about') }}">About the Institution</a></li>
                        <li><a href="{{ route('public.programs.index') }}">Academic Programs</a></li>
                        <li><a href="{{ route('public.campuses.index') }}">Our Campuses</a></li>
                        <li><a href="{{ route('public.announcements.index') }}">Notices &amp; News</a></li>
                        <li><a href="{{ route('public.contact') }}">Contact Us</a></li>
                    </ul>
                </div>
                <div class="col-md-4">
                    <h6 class="fw-bold mb-3">Portals</h6>
                    <ul class="list-unstyled small">
                        <li><a href="{{ route('login') }}">Staff Login</a></li>
                        <li><a href="{{ route('login') }}">Student Login</a></li>
                        <li><a href="{{ route('login') }}">Parent Login</a></li>
                    </ul>
                    @if ($siteInstitution?->eiin)
                        <p class="text-white-50 small mt-3 mb-0">EIIN: {{ $siteInstitution->eiin }}</p>
                    @endif
                </div>
            </div>
        </div>
        <div class="site-footer-bottom text-center py-3 small">
            &copy; {{ date('Y') }} {{ $siteName }}. All rights reserved.
        </div>
    </footer>

    <script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
</body>
</html>
