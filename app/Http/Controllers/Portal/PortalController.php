<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\Campus;
use App\Models\UserRole;
use App\Services\CampusScopeService;
use App\Services\PortalContextService;
use App\Services\PortalResolver;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortalController extends Controller
{
    public function __construct(
        private PortalContextService $context,
        private PortalResolver $resolver,
        private CampusScopeService $scope,
    ) {}

    /** Workspace picker — shown when the user holds multiple role grants. */
    public function select(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $grants = $this->context->sortedGrants($user);

        if ($grants->isEmpty()) {
            return redirect()->route('dashboard');
        }

        if ($grants->count() === 1) {
            return $this->activate($request, $grants->first());
        }

        $portals = $grants->map(function (UserRole $grant) {
            return [
                'grant' => $grant,
                'role' => $grant->role,
                'campus' => $grant->campus,
                'portal' => $this->resolver->portalForRole($grant->role->key),
                'dashboard' => $this->resolver->dashboardRouteForRole($grant->role->key) ?? 'dashboard',
            ];
        });

        return view('portal.select', [
            'portals' => $portals,
            'currentGrantId' => $request->session()->get('portal.user_role_id'),
        ]);
    }

    /** Switch the active role grant. Never expands permissions — the
     *  security boundary remains permission + data scope. */
    public function switch(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'user_role_id' => ['required', 'string'],
        ]);

        $user = $request->user();
        $grant = $this->context->sortedGrants($user)->firstWhere('id', $data['user_role_id']);

        abort_unless($grant, 403);

        $old = [
            'user_role_id' => $request->session()->get('portal.user_role_id'),
            'campus_id' => $request->session()->get('portal.campus_id'),
        ];

        $request->session()->put('portal.user_role_id', $grant->id);
        // Re-derive campus/department context for the new role.
        $resolved = $this->context->resolve(
            $user,
            $grant->id,
            $request->session()->get('portal.campus_id'),
            null,
        );
        $request->session()->put('portal.campus_id', $resolved['campus_id']);
        $request->session()->put('portal.department_id', $resolved['department_id']);
        $request->session()->regenerate();

        Audit::record('auth.role_switch', $user, $old, [
            'user_role_id' => $grant->id,
            'role_key' => $grant->role->key,
            'campus_id' => $resolved['campus_id'],
        ]);

        return redirect()->intended($this->resolver->dashboardRouteForRole($grant->role->key) ?? 'dashboard');
    }

    /** Switch campus context — only among campuses the user can access. */
    public function switchCampus(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'campus_id' => ['nullable', 'string'],
        ]);

        $user = $request->user();
        $campusId = $data['campus_id'] ?: null;

        if ($campusId !== null) {
            abort_unless($this->scope->canAccess($user, $campusId), 403);
        }

        $old = $request->session()->get('portal.campus_id');
        $request->session()->put('portal.campus_id', $campusId);

        Audit::record('auth.campus_switch', $user, ['campus_id' => $old], ['campus_id' => $campusId]);

        return redirect()->back();
    }

    /** Switch academic-year context (admin portal filter). */
    public function switchYear(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'academic_year_id' => ['nullable', 'string'],
        ]);

        $user = $request->user();
        $yearId = $data['academic_year_id'] ?: null;

        if ($yearId !== null) {
            abort_unless(
                AcademicYear::whereKey($yearId)
                    ->where('institution_id', $user->institution_id)
                    ->exists(),
                403
            );
        }

        $old = $request->session()->get('portal.academic_year_id');
        $request->session()->put('portal.academic_year_id', $yearId);

        // A term only exists inside its year — reset it on year change.
        if ($yearId !== $old) {
            $request->session()->put('portal.academic_term_id', null);
        }

        Audit::record('auth.year_switch', $user, ['academic_year_id' => $old], ['academic_year_id' => $yearId]);

        return redirect()->back();
    }

    /** Switch term/semester context within the selected academic year. */
    public function switchTerm(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'academic_term_id' => ['nullable', 'string'],
        ]);

        $user = $request->user();
        $termId = $data['academic_term_id'] ?: null;
        $yearId = $request->session()->get('portal.academic_year_id');

        if ($termId !== null) {
            abort_unless(
                AcademicTerm::whereKey($termId)
                    ->where('academic_year_id', $yearId)
                    ->exists(),
                403
            );
        }

        $old = $request->session()->get('portal.academic_term_id');
        $request->session()->put('portal.academic_term_id', $termId);

        Audit::record('auth.term_switch', $user, ['academic_term_id' => $old], ['academic_term_id' => $termId]);

        return redirect()->back();
    }

    private function activate(Request $request, UserRole $grant): RedirectResponse
    {
        $request->session()->put('portal.user_role_id', $grant->id);

        return redirect()->route($this->resolver->dashboardRouteForRole($grant->role->key) ?? 'dashboard');
    }
}
