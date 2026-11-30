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
use App\Services\CampusScopeService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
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

        $users = User::query()
            ->where('institution_id', $user->institution_id)
            ->with(['profile', 'roles', 'campusAssignments.campus'])
            ->when($q = request('q'), function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('phone', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%")
                        ->orWhereHas('profile', fn ($p) => $p->where('full_name_en', 'like', "%{$q}%")
                            ->orWhere('full_name_bn', 'like', "%{$q}%"));
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        // Campus-scoped admins only see users tied to their campuses.
        if (! $this->scope->isUnrestricted($user)) {
            $campusIds = $this->scope->campusIdsFor($user) ?? [];
            $users->setCollection(
                $users->getCollection()->filter(function (User $u) use ($campusIds) {
                    $uCampuses = $u->campusAssignments->pluck('campus_id')
                        ->merge($u->userRoles->whereNotNull('campus_id')->pluck('campus_id'))
                        ->all();

                    return $uCampuses !== [] && count(array_intersect($campusIds, $uCampuses)) > 0;
                })->values()
            );
        }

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
        ]);

        return redirect()->route('admin.users.show', $user)->with('status', 'User created.');
    }

    public function show(User $user): View
    {
        $this->authorize('view', $user);
        $user->load(['profile', 'roles', 'campusAssignments.campus', 'loginHistories' => fn ($q) => $q->latest()->limit(10)]);

        return view('admin.users.show', compact('user'));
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

        Audit::record('users.update', $user, $old, $user->only(array_keys($old)));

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

    private function syncRoles(User $user, array $roleIds): void
    {
        $allowed = $this->assignableRoles()->pluck('id')->all();
        $roleIds = array_values(array_intersect($roleIds, $allowed));

        $existing = $user->userRoles()->pluck('role_id')->all();

        foreach (array_diff($roleIds, $existing) as $roleId) {
            UserRole::create([
                'user_id' => $user->id,
                'role_id' => $roleId,
                'starts_on' => now()->toDateString(),
            ]);
        }

        $user->userRoles()->whereNotIn('role_id', $roleIds)->delete();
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
        $institutionId = request()->user()->institution_id;

        return Role::query()
            ->where(fn ($q) => $q->whereNull('institution_id')->orWhere('institution_id', $institutionId))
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
