<?php

namespace App\Http\Middleware;

use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\Campus;
use App\Services\CampusScopeService;
use App\Services\PortalContextService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves and normalizes the portal context (active role grant, campus,
 * department) for authenticated requests, and shares it with views.
 * Runs after `auth`; safe on guest requests (no-op).
 */
class PortalContext
{
    public function __construct(
        private PortalContextService $context,
        private CampusScopeService $scope,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        $session = $request->session();

        $resolved = $this->context->resolve(
            $user,
            $session->get('portal.user_role_id'),
            $session->get('portal.campus_id'),
            $session->get('portal.department_id'),
        );

        // Persist normalized context so stale session values self-heal.
        $session->put('portal.user_role_id', $resolved['grant']?->id);
        $session->put('portal.campus_id', $resolved['campus_id']);
        $session->put('portal.department_id', $resolved['department_id']);

        $request->attributes->set('portalContext', $resolved);

        View::share('portalContext', $resolved);
        View::share('portalGrants', $this->context->sortedGrants($user));
        View::share('portalCampus', $resolved['campus_id'] ? Campus::find($resolved['campus_id']) : null);
        View::share('portalCampuses', $this->scope->accessibleCampuses($user));

        // Academic-year context for the admin topbar selector. Only
        // resolved on admin routes; stale session values self-heal.
        if ($request->routeIs('admin.*')) {
            $years = AcademicYear::query()
                ->orderByDesc('starts_on')
                ->get(['id', 'name', 'status']);

            $yearId = $session->get('portal.academic_year_id');
            if ($yearId !== null && ! $years->contains('id', $yearId)) {
                $yearId = null;
                $session->put('portal.academic_year_id', null);
            }

            View::share('portalAcademicYears', $years);
            View::share('portalAcademicYear', $years->firstWhere('id', $yearId));

            // Terms belong to the selected year; without a year the term
            // selector is hidden and the session value is cleared.
            $terms = $yearId !== null
                ? AcademicTerm::query()
                    ->where('academic_year_id', $yearId)
                    ->orderBy('sequence')
                    ->get(['id', 'name', 'kind', 'starts_on', 'ends_on'])
                : collect();

            $termId = $session->get('portal.academic_term_id');
            if ($termId !== null && ! $terms->contains('id', $termId)) {
                $termId = null;
                $session->put('portal.academic_term_id', null);
            }
            if ($yearId === null) {
                $session->put('portal.academic_term_id', null);
                $termId = null;
            }

            View::share('portalAcademicTerms', $terms);
            View::share('portalAcademicTerm', $terms->firstWhere('id', $termId));
        }

        return $next($request);
    }
}
