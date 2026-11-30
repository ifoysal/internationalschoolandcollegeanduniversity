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
    $grants = $portalGrants ?? collect();
    $activeRoleName = $ctx['grant']?->role?->name;
    $activeRoleNameBn = $ctx['grant']?->role?->name_bn;
    $activeCampus = $portalCampus ?? null;
    $campusChoices = $portalCampuses ?? collect();
    $institution = auth()->user()->institution;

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

                @if ($grants->count() > 1)
                    <a href="{{ route('portal.select') }}" class="btn btn-sm btn-outline-primary">
                        {{ __('portal.topbar.switch_workspace') }}
                    </a>
                @endif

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
    });
</script>
@stack('scripts')
</body>
</html>
