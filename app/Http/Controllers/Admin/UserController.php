<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\Campus;
use App\Models\Role;
use App\Models\User;
use App\Models\UserCampusAssignment;
use App\Models\UserProfile;
use App\Models\UserRole;
use App\Models\UserSession;
use App\Services\CampusScopeService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private CampusScopeService $scope) {}

    public function index(): View
    {
        $this->authorize('viewAny', User::class);

        $user = request()->user();

        $query = User::query()
            ->where('institution_id', $user->institution_id)
            ->with(['profile', 'roles', 'campusAssignments.campus'])
            ->when($q = request('q'), function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('phone', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%")
                        ->orWhereHas('profile', fn ($p) => $p->where('full_name_en', 'like', "%{$q}%")
                            ->orWhere('full_name_bn', 'like', "%{$q}%"));
                });
            });

        // Campus-scoped admins only see users tied to their campuses —
        // enforced in the query so pagination stays correct.
        if (! $this->scope->isUnrestricted($user)) {
            $campusIds = $this->scope->campusIdsFor($user) ?? [];
            $today = now()->toDateString();

            $query->where(function ($w) use ($campusIds, $today) {
                $w->whereHas('campusAssignments', fn ($c) => $c->whereIn('campus_id', $campusIds === [] ? ['__none__'] : $campusIds))
                    ->orWhereHas('userRoles', fn ($r) => $r
                        ->whereIn('campus_id', $campusIds === [] ? ['__none__'] : $campusIds)
                        ->where(fn ($d) => $d->whereNull('starts_on')->orWhereDate('starts_on', '<=', $today))
                        ->where(fn ($d) => $d->whereNull('ends_on')->orWhereDate('ends_on', '>=', $today)));
            });
        }

        $users = $query->latest()->paginate(15)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('admin.users.form', [
            'user' => null,
            'roles' => $this->assignableRoles(),
            'campuses' => $this->assignableCampuses(),
        ]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $actor = $request->user();
        abort_if($actor->institution_id === null, 403);

        $data = $request->validated();

        $user = DB::transaction(function () use ($data, $actor) {
            $user = User::create([
                'institution_id' => $actor->institution_id,
                'phone' => $data['phone'] ?? null,
                'email' => $data['email'] ?? null,
                'password' => Hash::make($data['password']),
                'status' => $data['status'],
                'must_change_password' => true,
            ]);

            $this->syncProfile($user, $data);
            $this->syncRoles($user, $data['role_ids'] ?? []);
            $this->syncCampusAssignments($user, $data['campus_ids'] ?? [], $data['campus_access_level'] ?? 'member');

            return $user;
        });

        Audit::record('users.create', $user, null, [
            'phone' => $user->phone, 'email' => $user->email, 'status' => $user->status,
            'roles' => $user->roles()->pluck('key')->all(),
        ]);

        return redirect()->route('admin.users.show', $user)->with('status', 'User created.');
    }

    public function show(Request $request, User $user): View
    {
        $this->authorize('view', $user);
        $user->load([
            'profile', 'roles', 'campusAssignments.campus',
            'loginHistories' => fn ($q) => $q->latest()->limit(10),
            'sessions' => fn ($q) => $q->latest()->limit(10),
        ]);

        return view('admin.users.show', [
            'user' => $user,
            'canManageSessions' => $request->user()->hasPermission('users.manage'),
        ]);
    }

    public function revokeSession(Request $request, User $user, UserSession $session): RedirectResponse
    {
        $this->authorize('view', $user);
        abort_unless($session->user_id === $user->id, 404);

        if ($session->revoked_at === null) {
            $session->forceFill(['revoked_at' => now()])->save();
            Audit::record('users.session_revoked', $user, null, [
                'session_id' => $session->id,
                'device_name' => $session->device_name,
            ]);
        }

        return back()->with('status', 'Session revoked.');
    }

    public function revokeAllSessions(Request $request, User $user): RedirectResponse
    {
        $this->authorize('view', $user);

        $count = $user->sessions()
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);

        if ($count > 0) {
            Audit::record('users.sessions_revoked_all', $user, null, ['count' => $count]);
        }

        return back()->with('status', "Revoked {$count} active session(s).");
    }

    public function edit(User $user): View
    {
        $this->authorize('update', $user);
        $user->load(['profile', 'roles', 'campusAssignments']);

        return view('admin.users.form', [
            'user' => $user,
            'roles' => $this->assignableRoles(),
            'campuses' => $this->assignableCampuses(),
        ]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $data = $request->validated();
        $old = $user->only(['phone', 'email', 'status']);
        $oldRoles = $user->roles()->pluck('key')->sort()->values()->all();

        DB::transaction(function () use ($user, $data) {
            $user->fill([
                'phone' => $data['phone'] ?? null,
                'email' => $data['email'] ?? null,
                'status' => $data['status'],
            ]);

            if (! empty($data['password'])) {
                $user->password = Hash::make($data['password']);
                $user->must_change_password = true;
            }

            $user->save();

            $this->syncProfile($user, $data);
            $this->syncRoles($user, $data['role_ids'] ?? []);
            $this->syncCampusAssignments($user, $data['campus_ids'] ?? [], $data['campus_access_level'] ?? 'member');
        });

        Audit::record('users.update', $user, $old + ['roles' => $oldRoles], $user->only(array_keys($old)) + [
            'roles' => $user->roles()->pluck('key')->sort()->values()->all(),
        ]);

        return redirect()->route('admin.users.show', $user)->with('status', 'User updated.');
    }

    private function syncProfile(User $user, array $data): void
    {
        UserProfile::updateOrCreate(
            ['user_id' => $user->id],
            [
                'full_name_en' => $data['full_name_en'],
                'full_name_bn' => $data['full_name_bn'] ?? null,
                'gender' => $data['gender'] ?? null,
                'date_of_birth' => $data['date_of_birth'] ?? null,
                'preferred_locale' => $data['preferred_locale'] ?? 'en',
            ],
        );
    }

    /**
     * Reconcile role grants without destroying history: grants removed from
     * the form are expired (ends_on = yesterday) rather than deleted, and
     * re-added grants are revived. Grant changes are audited by callers.
     */
    private function syncRoles(User $user, array $roleIds): void
    {
        $allowed = $this->assignableRoles()->pluck('id')->all();
        $roleIds = array_values(array_intersect($roleIds, $allowed));

        $existing = $user->userRoles()->get()->keyBy('role_id');
        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();

        foreach ($existing as $roleId => $grant) {
            if (in_array($roleId, $roleIds, true)) {
                // Ensure the grant is active.
                if ($grant->ends_on !== null || ($grant->starts_on !== null && $grant->starts_on->toDateString() > $today)) {
                    $grant->forceFill(['starts_on' => $today, 'ends_on' => null])->save();
                }
            } elseif ($grant->ends_on === null) {
                $grant->forceFill(['ends_on' => $yesterday])->save();
            }
        }

        foreach ($roleIds as $roleId) {
            if (! $existing->has($roleId)) {
                UserRole::create([
                    'user_id' => $user->id,
                    'role_id' => $roleId,
                    'starts_on' => $today,
                ]);
            }
        }

        $user->flushAuthzCache();
    }

    private function syncCampusAssignments(User $user, array $campusIds, string $level): void
    {
        $allowed = $this->assignableCampuses()->pluck('id')->all();
        $campusIds = array_values(array_intersect($campusIds, $allowed));

        $user->campusAssignments()->whereNotIn('campus_id', $campusIds)->delete();

        foreach ($campusIds as $campusId) {
            UserCampusAssignment::updateOrCreate(
                ['user_id' => $user->id, 'campus_id' => $campusId],
                ['access_level' => $level],
            );
        }
    }

    private function assignableRoles()
    {
        $actor = request()->user();
        $institutionId = $actor->institution_id;

        $unrestricted = $this->scope->isUnrestricted($actor);
        // institution_admin requires an unrestricted grantor;
        // super_admin additionally requires the actor to hold super_admin.
        $restrictedKeys = [];
        if (! $unrestricted || ! $actor->hasRole('super_admin')) {
            $restrictedKeys[] = 'super_admin';
        }
        if (! $unrestricted) {
            $restrictedKeys[] = 'institution_admin';
        }

        return Role::query()
            ->where(fn ($q) => $q->whereNull('institution_id')->orWhere('institution_id', $institutionId))
            ->when($restrictedKeys !== [], fn ($q) => $q->whereNotIn('key', $restrictedKeys))
            ->orderBy('name')
            ->get();
    }

    private function assignableCampuses()
    {
        $user = request()->user();
        $ids = $this->scope->campusIdsFor($user);

        return Campus::query()
            ->where('institution_id', $user->institution_id)
            ->when($ids !== null, fn ($q) => $q->whereIn('id', $ids === [] ? ['__none__'] : $ids))
            ->orderBy('code')
            ->get();
    }
}
