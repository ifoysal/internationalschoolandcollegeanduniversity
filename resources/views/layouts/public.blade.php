<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', ($siteName ?? config('app.name')))</title>
    @hasSection('meta_description')
        <meta name="description" content="@yield('meta_description')">
    @endif
    <link rel="canonical" href="@yield('canonical', url()->current())">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:title" content="@yield('title', ($siteName ?? config('app.name')))">
    @hasSection('meta_description')
        <meta property="og:description" content="@yield('meta_description')">
    @endif
    <meta property="og:url" content="{{ url()->current() }}">
    @php $ogImage = $__env->yieldContent('og_image') ?: (($institution ?? $siteInstitution)?->logo_url); @endphp
    @if ($ogImage)
        <meta property="og:image" content="{{ $ogImage }}">
        <meta name="twitter:image" content="{{ $ogImage }}">
    @endif
    <meta name="twitter:card" content="summary">
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    @stack('jsonld')
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}">
</head>
<body class="site-body">
    <a class="skip-link" href="#main-content">{{ __('site.common.skip_to_content') }}</a>

    @php
        $siteName = $siteInstitution?->name_en ?? config('app.name');
        $siteNameBn = $siteInstitution?->name_bn;
        $sitePhone = $siteCampus?->phone;
        $currentLocale = app()->getLocale();
        $otherLocale = $currentLocale === 'bn' ? 'en' : 'bn';
        $otherLocaleLabel = $otherLocale === 'bn' ? 'বাংলা' : 'English';
        $navItems = \App\Support\PublicNavigation::primary();
        $utilityItems = \App\Support\PublicNavigation::utility();
        $cmsNav = \App\Services\PublicMenu::forLocation('header');
        $cmsUtility = \App\Services\PublicMenu::forLocation('utility');
        $cmsMobile = \App\Services\PublicMenu::forLocation('mobile');
        $cmsFooter = \App\Services\PublicMenu::forLocation('footer');
        $mobileNav = $cmsMobile ?? $cmsNav;
    @endphp

    {{-- Announcement ticker --}}
    @if (isset($tickerAnnouncement) && $tickerAnnouncement)
        <div class="site-ticker" role="region" aria-label="{{ __('site.nav.news') }}">
            <div class="container d-flex align-items-center py-1">
                <span class="ticker-label">{{ ucfirst($tickerAnnouncement->type) }}</span>
                <a href="{{ route('public.announcements.show', $tickerAnnouncement) }}" class="ticker-text">
                    {{ app()->getLocale() === 'bn' && $tickerAnnouncement->title_bn ? $tickerAnnouncement->title_bn : $tickerAnnouncement->title }}
                </a>
            </div>
        </div>
    @endif

    {{-- Utility bar --}}
    <div class="site-utility">
        <div class="container d-flex justify-content-between align-items-center py-1">
            <div class="site-utility-left">
                @if ($siteNameBn)<span class="me-2 bn-text">{{ $siteNameBn }}</span>@endif
                <span>{{ $siteName }}</span>
                @if ($sitePhone)
                    <a href="tel:{{ preg_replace('/\s+/', '', $sitePhone) }}" class="utility-link d-none d-md-inline ms-3">&#9742; {{ $sitePhone }}</a>
                @endif
            </div>
            <div class="site-utility-right d-flex align-items-center gap-3">
                @if ($cmsUtility)
                    @foreach ($cmsUtility as $item)
                        <a href="{{ $item['url'] }}" class="utility-link" @if($item['target'] === '_blank') target="_blank" rel="noopener" @endif>{{ $item['label'] }}</a>
                    @endforeach
                @else
                    @foreach ($utilityItems as $item)
                        <a href="{{ route($item['route']) }}" class="utility-link">{{ __("site.{$item['key']}") }}</a>
                    @endforeach
                @endif
                <a href="{{ route('locale.switch', $otherLocale) }}" class="utility-link locale-switch" hreflang="{{ $otherLocale }}">
                    {{ $otherLocaleLabel }}
                </a>
            </div>
        </div>
    </div>

    {{-- Main navigation --}}
    <nav class="navbar navbar-expand-lg site-navbar sticky-top" aria-label="{{ __('site.nav.home') }}">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="{{ route('public.home') }}">
                @if ($siteInstitution?->logo_url)
                    <img src="{{ $siteInstitution->logo_url }}" alt="{{ $siteName }}" class="site-logo-img">
                @else
                    <span class="site-logo" aria-hidden="true">{{ mb_substr($siteName, 0, 1) }}</span>
                @endif
                <span class="ms-2">
                    <span class="d-block fw-bold lh-1">{{ $siteName }}</span>
                    @if ($siteNameBn)<small class="brand-sub">{{ $siteNameBn }}</small>@endif
                </span>
            </a>
            @if ($cmsNav)
                <div class="d-none d-lg-block ms-lg-auto">
                    <ul class="navbar-nav align-items-lg-center">
                        @foreach ($cmsNav as $item)
                            @php
                                $itemPath = $item['url'] ? parse_url($item['url'], PHP_URL_PATH) : null;
                                $itemActive = $itemPath && $itemPath !== '/' && request()->is(ltrim($itemPath, '/'));
                            @endphp
                            <li class="nav-item {{ $item['children']->isNotEmpty() ? 'dropdown' : '' }}">
                                @if ($item['children']->isNotEmpty())
                                    <a class="nav-link dropdown-toggle {{ $itemActive ? 'active' : '' }}" href="{{ $item['url'] ?? '#' }}" role="button" data-bs-toggle="dropdown" aria-expanded="false" @if($item['target'] === '_blank') target="_blank" rel="noopener" @endif>{{ $item['label'] }}</a>
                                    <ul class="dropdown-menu">
                                        @if ($item['url'] && $item['url'] !== '#')
                                            <li><a class="dropdown-item {{ $itemActive ? 'active' : '' }}" href="{{ $item['url'] }}" @if($item['target'] === '_blank') target="_blank" rel="noopener" @endif>{{ $item['label'] }}</a></li>
                                            <li><hr class="dropdown-divider"></li>
                                        @endif
                                        @foreach ($item['children'] as $child)
                                            @php $childPath = $child['url'] ? parse_url($child['url'], PHP_URL_PATH) : null; @endphp
                                            <li><a class="dropdown-item {{ $childPath && request()->is(ltrim($childPath, '/')) ? 'active' : '' }}" href="{{ $child['url'] }}" @if($child['target'] === '_blank') target="_blank" rel="noopener" @endif>{{ $child['label'] }}</a></li>
                                        @endforeach
                                    </ul>
                                @else
                                    <a class="nav-link {{ $itemActive ? 'active' : '' }}" href="{{ $item['url'] ?? '#' }}" @if($item['target'] === '_blank') target="_blank" rel="noopener" @endif>{{ $item['label'] }}</a>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @else
                <div class="d-none d-lg-block ms-lg-auto">
                    <ul class="navbar-nav align-items-lg-center">
                        @foreach ($navItems as $item)
                            @php
                                $isActive = (array) ($item['match'] ?? $item['route']);
                                $active = collect((array) $isActive)->contains(fn ($p) => request()->routeIs($p));
                                $hasChildren = ! empty($item['children']);
                            @endphp
                            <li class="nav-item {{ $hasChildren ? 'dropdown' : '' }}">
                                @if ($hasChildren)
                                    <a class="nav-link dropdown-toggle {{ $active ? 'active' : '' }}" href="{{ route($item['route']) }}" role="button" data-bs-toggle="dropdown" aria-expanded="false">{{ __("site.{$item['key']}") }}</a>
                                    <ul class="dropdown-menu">
                                        <li><a class="dropdown-item {{ $active ? 'active' : '' }}" href="{{ route($item['route']) }}">{{ __("site.{$item['key']}") }}</a></li>
                                        <li><hr class="dropdown-divider"></li>
                                        @foreach ($item['children'] as $child)
                                            @php $childActive = request()->routeIs($child['route']); @endphp
                                            <li><a class="dropdown-item {{ $childActive ? 'active' : '' }}" href="{{ route($child['route']) }}">{{ __("site.{$child['key']}") }}</a></li>
                                        @endforeach
                                    </ul>
                                @else
                                    <a class="nav-link {{ $active ? 'active' : '' }}" href="{{ route($item['route']) }}">{{ __("site.{$item['key']}") }}</a>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <a href="{{ route('public.admissions.inquire') }}" class="btn btn-site-gold btn-sm navbar-cta d-none d-lg-inline-flex">{{ __('site.utility.apply') }}</a>
            <button class="navbar-toggler border-0 d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#siteNavOffcanvas" aria-controls="siteNavOffcanvas" aria-label="{{ __('site.nav.home') }} menu">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="offcanvas offcanvas-end site-offcanvas" tabindex="-1" id="siteNavOffcanvas" aria-labelledby="siteNavOffcanvasLabel">
                <div class="offcanvas-header">
                    <h5 class="offcanvas-title" id="siteNavOffcanvasLabel">{{ $siteName }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
                </div>
                <div class="offcanvas-body">
                    <ul class="navbar-nav">
                        @if ($mobileNav)
                            @foreach ($mobileNav as $item)
                                @php
                                    $mPath = $item['url'] ? parse_url($item['url'], PHP_URL_PATH) : null;
                                    $mActive = $mPath && $mPath !== '/' && request()->is(ltrim($mPath, '/'));
                                @endphp
                                <li class="nav-item">
                                    <a class="nav-link {{ $mActive ? 'active' : '' }}" href="{{ $item['url'] ?? '#' }}" @if($item['target'] === '_blank') target="_blank" rel="noopener" @endif>{{ $item['label'] }}</a>
                                    @if ($item['children']->isNotEmpty())
                                        <ul class="nav flex-column submenu">
                                            @foreach ($item['children'] as $child)
                                                @php $cPath = $child['url'] ? parse_url($child['url'], PHP_URL_PATH) : null; @endphp
                                                <li class="nav-item"><a class="nav-link small {{ $cPath && request()->is(ltrim($cPath, '/')) ? 'active' : '' }}" href="{{ $child['url'] }}" @if($child['target'] === '_blank') target="_blank" rel="noopener" @endif>{{ $child['label'] }}</a></li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </li>
                            @endforeach
                        @else
                            @foreach ($navItems as $item)
                                @php
                                    $isActive = (array) ($item['match'] ?? $item['route']);
                                    $active = collect((array) $isActive)->contains(fn ($p) => request()->routeIs($p));
                                @endphp
                                <li class="nav-item">
                                    <a class="nav-link {{ $active ? 'active' : '' }}" href="{{ route($item['route']) }}">{{ __("site.{$item['key']}") }}</a>
                                    @if (!empty($item['children']))
                                        <ul class="nav flex-column submenu">
                                            @foreach ($item['children'] as $child)
                                                <li class="nav-item">
                                                    <a class="nav-link small" href="{{ route($child['route']) }}">{{ __("site.{$child['key']}") }}</a>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </li>
                            @endforeach
                        @endif
                    </ul>
                    @if ($sitePhone || $siteCampus?->address)
                        <div class="offcanvas-contact">
                            @if ($sitePhone)<div>&#9742; <a href="tel:{{ preg_replace('/\s+/', '', $sitePhone) }}">{{ $sitePhone }}</a></div>@endif
                            @if ($siteCampus?->address)<div class="mt-1">{{ $siteCampus->address }}</div>@endif
                        </div>
                    @endif
                    <hr>
                    <a href="{{ route('public.admissions.inquire') }}" class="btn btn-site-gold btn-sm w-100 mb-2">{{ __('site.utility.apply') }}</a>
                    <a href="{{ route('public.access') }}" class="btn btn-outline-light btn-sm w-100 mb-2">{{ __('site.utility.portals') }}</a>
                    <a href="{{ route('locale.switch', $otherLocale) }}" class="btn btn-outline-light btn-sm w-100 mb-2" hreflang="{{ $otherLocale }}">{{ $otherLocaleLabel }}</a>
                    <a href="{{ route('login') }}" class="btn btn-outline-light btn-sm w-100">{{ __('site.utility.staff_login') }}</a>
                </div>
            </div>
        </div>
    </nav>

    @include('public.partials.page-top-banners')

    <main id="main-content">
        @if (session('status'))
            <div class="container mt-3"><div class="alert alert-success" role="status">{{ session('status') }}</div></div>
        @endif
        @if ($errors->any())
            <div class="container mt-3"><div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
        @endif
        @yield('content')
    </main>

    <footer class="site-footer mt-5">
        <div class="container py-5">
            <div class="row g-4">
                <div class="col-lg-4 col-md-6">
                    <h5 class="fw-bold mb-3">{{ $siteName }}</h5>
                    @if ($siteNameBn)<p class="brand-sub mb-1">{{ $siteNameBn }}</p>@endif
                    <p class="footer-text small mb-0">
                        {{ $siteCampus?->address ?? '' }}
                        @if ($siteCampus?->address && $sitePhone)<br>@endif
                        @if ($sitePhone)&#9742; {{ $sitePhone }}@endif
                    </p>
                    @if ($siteInstitution?->eiin)
                        <p class="footer-text small mt-3 mb-0">EIIN: {{ $siteInstitution->eiin }}</p>
                    @endif
                </div>
                <div class="col-lg-2 col-md-6">
                    <h6 class="fw-bold mb-3">{{ __('site.footer.quick_links') }}</h6>
                    <ul class="list-unstyled small footer-links">
                        @if ($cmsFooter)
                            @foreach ($cmsFooter as $item)
                                <li><a href="{{ $item['url'] ?? '#' }}" @if($item['target'] === '_blank') target="_blank" rel="noopener" @endif>{{ $item['label'] }}</a></li>
                                @foreach ($item['children'] as $child)
                                    <li class="ps-3"><a href="{{ $child['url'] }}" @if($child['target'] === '_blank') target="_blank" rel="noopener" @endif>{{ $child['label'] }}</a></li>
                                @endforeach
                            @endforeach
                        @else
                            @foreach (\App\Support\PublicNavigation::footerLinks() as $link)
                                <li><a href="{{ route($link['route']) }}">{{ __("site.{$link['key']}") }}</a></li>
                            @endforeach
                        @endif
                    </ul>
                </div>
                <div class="col-lg-3 col-md-6">
                    <h6 class="fw-bold mb-3">{{ __('site.footer.portals') }}</h6>
                    <ul class="list-unstyled small footer-links">
                        <li><a href="{{ route('public.access') }}#portal-students">{{ __('site.access.students_title') }}</a></li>
                        <li><a href="{{ route('public.access') }}#portal-staff">{{ __('site.access.staff_title') }}</a></li>
                        <li><a href="{{ route('public.access') }}#portal-admin">{{ __('site.access.admin_title') }}</a></li>
                        <li><a href="{{ route('login') }}">{{ __('site.utility.staff_login') }}</a></li>
                    </ul>
                    <p class="footer-text small mt-3 mb-0">
                        {{ __('site.utility.language') }} / English
                    </p>
                </div>
                <div class="col-lg-3 col-md-6">
                    <h6 class="fw-bold mb-3">{{ __('site.footer.contact') }}</h6>
                    <ul class="list-unstyled small footer-links">
                        <li><a href="{{ route('public.contact') }}">{{ __('site.nav.contact') }}</a></li>
                        @if ($sitePhone)<li>&#9742; {{ $sitePhone }}</li>@endif
                        @if ($siteCampus?->address)<li>{{ $siteCampus->address }}</li>@endif
                    </ul>
                </div>
            </div>
        </div>
        <div class="site-footer-bottom text-center py-3 small">
            &copy; {{ date('Y') }} {{ $siteName }}. {{ __('site.footer.rights') }}
        </div>
    </footer>

    <script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
</body>
</html>
