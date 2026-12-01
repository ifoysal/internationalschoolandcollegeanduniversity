<?php

namespace App\Http\Controllers;

use App\Services\Dashboards\AdminDashboardService;
use App\Services\PortalContextService;
use App\Services\PortalResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private PortalContextService $context,
        private PortalResolver $resolver,
        private AdminDashboardService $adminDashboard,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $resolved = $request->attributes->get('portalContext')
            ?? $this->context->resolve($user);

        $target = $this->resolver->defaultDashboardFor($user, $resolved['grant'] ?? null);

        // Redirect generic /dashboard to the resolved portal dashboard once.
        if ($target !== 'dashboard' && ! $request->routeIs('admin.*')) {
            return redirect()->route($target);
        }

        if ($request->routeIs('admin.dashboard')) {
            return view('admin.dashboard', [
                'user' => $user->loadMissing('profile', 'roles.permissions'),
                'portalTarget' => $target,
                'dashboard' => $this->adminDashboard->data(
                    $user,
                    $request->session()->get('portal.academic_year_id'),
                    $request->session()->get('portal.academic_term_id')
                ),
            ]);
        }

        return view('dashboard', [
            'user' => $user->loadMissing('profile', 'roles.permissions'),
            'portalTarget' => $target,
        ]);
    }
}
