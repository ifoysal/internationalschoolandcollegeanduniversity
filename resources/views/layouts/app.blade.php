@php
    $routeName = request()->route()?->getName() ?? '';
    $ctx = $portalContext ?? null;
    // Portal key: route-name prefix wins (admin.*, parent.*, self.*),
    // otherwise fall back to the portal owning the active role grant.
    $portalKey = null;
    foreach (array_keys(config('portal.portals', [])) as $key) {
        if (str_starts_with($routeName, $key.'.')) {
            $portalKey = $key;
            break;
        }
    }
    $portalKey ??= app(\App\Services\PortalResolver::class)->portalForRole($ctx['role_key'] ?? null) ?? 'self';
    $portalCfg = config("portal.portals.{$portalKey}", config('portal.portals.self'));
    $navGroups = \App\Support\PortalNavigation::menu($portalKey, auth()->user());
    // Live pending-count badges on admin nav items (route name => count).
    $navBadges = $portalKey === 'admin' ? \App\Support\NavBadges::forUser(auth()->user()) : [];
    if ($navBadges !== []) {
        foreach ($navGroups as &$navGroup) {
            foreach ($navGroup['items'] as &$navItem) {
                $navItem['badge'] = $navBadges[$navItem['route']] ?? null;
                foreach ($navItem['children'] as &$navChild) {
                    $navChild['badge'] = $navBadges[$navChild['route']] ?? null;
                }
                unset($navChild);
            }
            unset($navItem);
        }
        unset($navGroup);
    }
    $grants = $portalGrants ?? collect();
    $activeRoleName = $ctx['grant']?->role?->name;
    $activeRoleNameBn = $ctx['grant']?->role?->name_bn;
    $activeCampus = $portalCampus ?? null;
    $campusChoices = $portalCampuses ?? collect();
    $institution = auth()->user()->institution;

    // Topbar: unread internal notices + admin global search.
    $noticeBell = \App\Support\NoticeBell::forUser(auth()->user());
    $quickActions = $portalKey === 'admin' ? \App\Support\QuickActions::for(auth()->user()) : [];
    $noticesRoute = match ($portalKey) {
        'student' => 'student.notices.index',
        'teacher' => 'teacher.notices.index',
        'staff' => 'staff.notices.index',
        'parent' => 'parent.notices.index',
        default => 'self.dashboard',
    };

    // Active trail for the topbar breadcrumb: group → item → child.
    $crumbTrail = [];
    foreach ($navGroups as $navGroup) {
        foreach ($navGroup['items'] as $navItem) {
            $itemActive = $navItem['active'];
            $childActive = null;
            foreach ($navItem['children'] as $navChild) {
                if ($navChild['active']) {
                    $childActive = $navChild;
                    break;
                }
            }
            if ($itemActive) {
                if ($navGroup['key']) {
                    $crumbTrail[] = __($navGroup['key']);
                }
                $crumbTrail[] = $navItem['label'];
                if ($childActive) {
                    $crumbTrail[] = $childActive['label'];
                }
                break 2;
            }
        }
    }
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name'))</title>
    <script>
        // Apply persisted theme before first paint to avoid a flash.
        document.documentElement.setAttribute(
            'data-bs-theme',
            localStorage.getItem('erp-theme') === 'dark' ? 'dark' : 'light'
        );
    </script>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @stack('styles')
</head>
<body>
<a class="visually-hidden-focusable erp-skip-link" href="#erpContent">{{ __('portal.a11y.skip_to_content') }}</a>
<div class="erp-shell">
    {{-- Sidebar / off-canvas navigation --}}
    <div class="offcanvas-lg offcanvas-start erp-sidebar" tabindex="-1" id="erpSidebar">
        <div class="offcanvas-header erp-sidebar-header">
            <div class="erp-sidebar-brand-wrap">
                @if ($institution?->logo_url)
                    <img src="{{ $institution->logo_url }}" alt="" class="erp-sidebar-logo">
                @endif
                <div>
                    <a class="erp-sidebar-brand" href="{{ route($portalCfg['dashboard']) }}">
                        {{ $institution?->name_en ?? config('app.name') }}
                    </a>
                    <div class="erp-sidebar-institution small">
                        {{ $institution?->name_bn }}
                    </div>
                </div>
            </div>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#erpSidebar"></button>
        </div>
        <div class="offcanvas-body erp-sidebar-body p-0">
            <div class="erp-nav-search">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-transparent border-0" aria-hidden="true">
                        <i class="bi bi-search"></i>
                    </span>
                    <input type="search" id="erpNavSearch" class="form-control"
                           placeholder="{{ __('portal.nav.filter_placeholder') }}"
                           aria-label="{{ __('portal.nav.filter_placeholder') }}"
                           autocomplete="off">
                </div>
            </div>
            <nav class="erp-nav" aria-label="{{ __('portal.nav.main') }}">
                @foreach ($navGroups as $group)
                    @php $groupId = 'navGroup'.$loop->index; @endphp
                    <div class="erp-nav-group">
                        @if ($group['key'])
                            <button type="button" class="erp-nav-group-title erp-nav-toggle"
                                    data-bs-toggle="collapse" data-bs-target="#{{ $groupId }}"
                                    aria-expanded="true"
                                    aria-controls="{{ $groupId }}">
                                <span class="erp-nav-group-dot" aria-hidden="true"></span>
                                <span class="erp-nav-group-label">{{ __($group['key']) }}</span>
                                <i class="bi bi-chevron-down erp-nav-chevron" aria-hidden="true"></i>
                            </button>
                        @endif
                        <div id="{{ $group['key'] ? $groupId : 'navGroupPlain'.$loop->index }}"
                             class="collapse show">
                            <ul class="nav flex-column">
                                @foreach ($group['items'] as $item)
                                    <li class="nav-item">
                                        <a class="nav-link {{ $item['active'] && empty($item['children']) ? 'active' : '' }}"
                                           href="{{ route($item['route']) }}">
                                            @if ($item['icon'])<i class="bi bi-{{ $item['icon'] }}" aria-hidden="true"></i>@endif
                                            <span>{{ $item['label'] }}</span>
                                            @if (! empty($item['badge']))
                                                <span class="badge rounded-pill bg-danger ms-auto">{{ $item['badge'] > 99 ? '99+' : $item['badge'] }}</span>
                                            @endif
                                            @if (! empty($item['children']))
                                                <i class="bi bi-chevron-right erp-nav-item-chevron" aria-hidden="true"></i>
                                            @endif
                                        </a>
                                        @if (! empty($item['children']))
                                            <ul class="nav flex-column erp-nav-sub">
                                                @foreach ($item['children'] as $child)
                                                    <li class="nav-item">
                                                        <a class="nav-link {{ $child['active'] ? 'active' : '' }}"
                                                           href="{{ route($child['route']) }}">
                                                            <span>{{ $child['label'] }}</span>
                                                            @if (! empty($child['badge']))
                                                                <span class="badge rounded-pill bg-danger ms-auto">{{ $child['badge'] > 99 ? '99+' : $child['badge'] }}</span>
                                                            @endif
                                                        </a>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endforeach
            </nav>
        </div>
        <div class="erp-sidebar-footer">
            <span class="erp-sidebar-footer-text">{{ __('portal.footer.erp') }}</span>
        </div>
    </div>

    {{-- Main column --}}
    <div class="erp-main">
        <header class="erp-topbar">
            <button class="btn btn-sm btn-outline-secondary d-lg-none" type="button"
                    data-bs-toggle="offcanvas" data-bs-target="#erpSidebar" aria-controls="erpSidebar"
                    aria-label="{{ __('portal.a11y.toggle_navigation') }}">
                <span class="navbar-toggler-icon"></span>
            </button>

            <nav class="erp-breadcrumb" aria-label="{{ __('portal.a11y.breadcrumb') }}">
                <a class="erp-crumb erp-crumb-portal" href="{{ route($portalCfg['dashboard']) }}">
                    {{ __($portalCfg['label_key']) }}
                </a>
                @foreach ($crumbTrail as $crumb)
                    <i class="bi bi-chevron-right erp-crumb-sep" aria-hidden="true"></i>
                    <span class="erp-crumb {{ $loop->last ? 'erp-crumb-current' : '' }}">{{ $crumb }}</span>
                @endforeach
                @hasSection('page_heading')
                    <i class="bi bi-chevron-right erp-crumb-sep" aria-hidden="true"></i>
                    <span class="erp-crumb erp-crumb-current">@yield('page_heading')</span>
                @endif
            </nav>

            <div class="erp-topbar-actions ms-auto">
                @if ($portalKey === 'admin' && \Illuminate\Support\Facades\Route::has('admin.search.index'))
                    <form method="GET" action="{{ route('admin.search.index') }}" class="d-none d-md-flex">
                        <div class="input-group input-group-sm" style="width:220px">
                            <input type="text" name="q" class="form-control" placeholder="{{ __('portal.search.placeholder') }}" value="{{ request()->routeIs('admin.search.index') ? request('q') : '' }}">
                            <button class="btn btn-outline-secondary" type="submit" aria-label="{{ __('portal.search.button') }}">
                                <i class="bi bi-search" aria-hidden="true"></i>
                            </button>
                        </div>
                    </form>
                @endif

                @if ($quickActions !== [])
                    <div class="dropdown">
                        <button class="btn btn-sm btn-primary" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-plus-lg" aria-hidden="true"></i>
                            <span class="d-none d-md-inline">{{ __('portal.topbar.quick_actions') }}</span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            @foreach ($quickActions as $action)
                                <li>
                                    <a class="dropdown-item" href="{{ route($action['route']) }}">
                                        <i class="bi bi-{{ $action['icon'] }} me-2" aria-hidden="true"></i>{{ __($action['label']) }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="dropdown">
                    <button class="btn btn-sm btn-outline-secondary position-relative" type="button"
                            data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('portal.notices.title') }}">
                        <i class="bi bi-bell" aria-hidden="true"></i>
                        @if ($noticeBell['count'] > 0)
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">{{ $noticeBell['count'] > 99 ? '99+' : $noticeBell['count'] }}</span>
                        @endif
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end" style="min-width:280px">
                        <li class="dropdown-header">{{ __('portal.notices.title') }}</li>
                        @forelse ($noticeBell['items'] as $n)
                            <li>
                                <a class="dropdown-item small" href="{{ route($noticesRoute) }}">
                                    {{ app()->getLocale() === 'bn' && $n->title_bn ? $n->title_bn : $n->title }}
                                    <div class="text-muted">{{ \Illuminate\Support\Carbon::parse($n->published_at)->diffForHumans() }}</div>
                                </a>
                            </li>
                        @empty
                            <li><span class="dropdown-item-text small text-muted">{{ __('portal.notices.empty') }}</span></li>
                        @endforelse
                        @if ($noticeBell['count'] > 0)
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form method="POST" action="{{ route('self.notices.read') }}">
                                    @csrf
                                    <button type="submit" class="dropdown-item small">{{ __('portal.notices.mark_all_read') }}</button>
                                </form>
                            </li>
                        @endif
                    </ul>
                </div>

                @if ($activeRoleName)
                    <span class="erp-chip" title="{{ __('portal.topbar.active_role') }}">
                        {{ app()->getLocale() === 'bn' && $activeRoleNameBn ? $activeRoleNameBn : $activeRoleName }}
                    </span>
                @endif

                @if ($campusChoices->count() > 1)
                    <form method="POST" action="{{ route('portal.campus') }}" class="d-inline">
                        @csrf
                        <select name="campus_id" class="form-select form-select-sm erp-chip-select"
                                onchange="this.form.submit()" aria-label="{{ __('portal.topbar.campus') }}">
                            <option value="">{{ __('portal.topbar.all_campuses') }}</option>
                            @foreach ($campusChoices as $campus)
                                <option value="{{ $campus->id }}" @selected($activeCampus?->id === $campus->id)>
                                    {{ app()->getLocale() === 'bn' && $campus->name_bn ? $campus->name_bn : $campus->name_en }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                @elseif ($activeCampus)
                    <span class="erp-chip">
                        {{ app()->getLocale() === 'bn' && $activeCampus->name_bn ? $activeCampus->name_bn : $activeCampus->name_en }}
                    </span>
                @endif

                @if ($portalKey === 'admin' && isset($portalAcademicYears) && $portalAcademicYears->isNotEmpty())
                    <form method="POST" action="{{ route('portal.year') }}" class="d-inline">
                        @csrf
                        <select name="academic_year_id" class="form-select form-select-sm erp-chip-select"
                                onchange="this.form.submit()" aria-label="{{ __('portal.topbar.academic_year') }}">
                            <option value="">{{ __('portal.topbar.all_years') }}</option>
                            @foreach ($portalAcademicYears as $year)
                                <option value="{{ $year->id }}" @selected($portalAcademicYear?->id === $year->id)>
                                    {{ $year->name }}{{ $year->status === 'open' ? ' · '.__('portal.topbar.year_active') : '' }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                @endif

                @if ($portalKey === 'admin' && isset($portalAcademicTerms) && $portalAcademicTerms->isNotEmpty())
                    <form method="POST" action="{{ route('portal.term') }}" class="d-inline">
                        @csrf
                        <select name="academic_term_id" class="form-select form-select-sm erp-chip-select"
                                onchange="this.form.submit()" aria-label="{{ __('portal.topbar.academic_term') }}">
                            <option value="">{{ __('portal.topbar.all_terms') }}</option>
                            @foreach ($portalAcademicTerms as $term)
                                <option value="{{ $term->id }}" @selected($portalAcademicTerm?->id === $term->id)>
                                    {{ $term->name }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                @endif

                @if ($grants->count() > 1)
                    <a href="{{ route('portal.select') }}" class="btn btn-sm btn-outline-primary">
                        {{ __('portal.topbar.switch_workspace') }}
                    </a>
                @endif

                <a href="{{ route('locale.switch', app()->getLocale() === 'bn' ? 'en' : 'bn') }}"
                   class="btn btn-sm btn-outline-secondary" hreflang="{{ app()->getLocale() === 'bn' ? 'en' : 'bn' }}"
                   title="{{ __('portal.topbar.language') }}">
                    {{ app()->getLocale() === 'bn' ? 'English' : 'বাংলা' }}
                </a>

                <button type="button" id="erpThemeToggle" class="btn btn-sm btn-outline-secondary"
                        aria-label="{{ __('portal.topbar.toggle_theme') }}" title="{{ __('portal.topbar.toggle_theme') }}">
                    <i class="bi bi-sun" aria-hidden="true"></i>
                </button>

                <div class="dropdown">
                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle erp-user-btn" type="button"
                            data-bs-toggle="dropdown" aria-expanded="false">
                        @php $displayName = auth()->user()->profile?->full_name_en ?? auth()->user()->email ?? auth()->user()->phone; @endphp
                        <span class="erp-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($displayName, 0, 1)) }}</span>
                        <span class="erp-user-name">{{ $displayName }}</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="{{ route('portal.select') }}">{{ __('portal.topbar.my_portals') }}</a></li>
                        <li><a class="dropdown-item" href="{{ route('security.edit') }}">{{ __('portal.topbar.security') }}</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item">{{ __('portal.topbar.logout') }}</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="erp-content container-fluid py-4" id="erpContent">
            @if (session('status'))
                <div class="alert alert-success alert-dismissible fade show erp-alert" role="alert">
                    <i class="bi bi-check-circle-fill me-2" aria-hidden="true"></i>{{ session('status') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('portal.a11y.dismiss') }}"></button>
                </div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show erp-alert" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2" aria-hidden="true"></i>{{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('portal.a11y.dismiss') }}"></button>
                </div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger alert-dismissible fade show erp-alert" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2" aria-hidden="true"></i>
                    <strong>{{ __('portal.forms.validation_failed') }}</strong>
                    <ul class="mb-0 mt-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('portal.a11y.dismiss') }}"></button>
                </div>
            @endif
            @yield('content')
        </main>

        <footer class="erp-footer text-center text-muted small py-3">
            {{ $institution?->name_en ?? config('app.name') }} · {{ __('portal.footer.erp') }} · {{ date('Y') }}
        </footer>
    </div>
</div>

<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script>
    // Keep the active sidebar item visible — the nav body scrolls
    // independently, so jump to the current page's link on load.
    document.addEventListener('DOMContentLoaded', function () {
        var active = document.querySelector('.erp-sidebar-body .nav-link.active');
        if (active && active.scrollIntoView) {
            active.scrollIntoView({ block: 'nearest' });
        }

        // Auto-dismiss success alerts after a few seconds.
        document.querySelectorAll('.erp-alert.alert-success').forEach(function (el) {
            setTimeout(function () {
                if (window.bootstrap && bootstrap.Alert) {
                    bootstrap.Alert.getOrCreateInstance(el).close();
                }
            }, 5000);
        });

        initThemeToggle();
        initNavSearch();
        initNavPersistence();
    });

    function initThemeToggle() {
        var btn = document.getElementById('erpThemeToggle');
        if (!btn) return;

        var applyIcon = function () {
            var dark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
            btn.innerHTML = '<i class="bi bi-' + (dark ? 'moon-stars' : 'sun') + '" aria-hidden="true"></i>';
        };
        applyIcon();

        btn.addEventListener('click', function () {
            var dark = document.documentElement.getAttribute('data-bs-theme') !== 'dark';
            document.documentElement.setAttribute('data-bs-theme', dark ? 'dark' : 'light');
            localStorage.setItem('erp-theme', dark ? 'dark' : 'light');
            applyIcon();
        });
    }

    function initNavSearch() {
        var input = document.getElementById('erpNavSearch');
        var nav = document.querySelector('.erp-sidebar-body .erp-nav');
        if (!input || !nav) return;

        input.addEventListener('input', function () {
            var q = input.value.trim().toLowerCase();
            nav.classList.toggle('erp-nav-searching', q.length > 0);

            nav.querySelectorAll('.erp-nav-group').forEach(function (group) {
                var anyVisible = false;
                group.querySelectorAll(':scope > .collapse > ul > li.nav-item').forEach(function (item) {
                    var text = item.textContent.toLowerCase();
                    var match = q.length === 0 || text.indexOf(q) !== -1;
                    item.style.display = match ? '' : 'none';
                    if (match) anyVisible = true;
                });
                group.style.display = anyVisible ? '' : 'none';
            });
        });
    }

    function initNavPersistence() {
        var KEY = 'erp-nav-collapsed';
        var nav = document.querySelector('.erp-sidebar-body .erp-nav');
        if (!nav) return;

        var collapsed = {};
        try { collapsed = JSON.parse(localStorage.getItem(KEY) || '{}'); } catch (e) {}

        // Restore collapsed groups.
        nav.querySelectorAll('.erp-nav-toggle').forEach(function (toggle) {
            var target = document.getElementById(toggle.getAttribute('data-bs-target').slice(1));
            if (!target) return;
            if (collapsed[target.id]) {
                target.classList.remove('show');
                toggle.setAttribute('aria-expanded', 'false');
            }
            target.addEventListener('shown.bs.collapse', function () {
                collapsed[target.id] = false;
                localStorage.setItem(KEY, JSON.stringify(collapsed));
            });
            target.addEventListener('hidden.bs.collapse', function () {
                collapsed[target.id] = true;
                localStorage.setItem(KEY, JSON.stringify(collapsed));
            });
        });
    }
</script>
@stack('scripts')
</body>
</html>
