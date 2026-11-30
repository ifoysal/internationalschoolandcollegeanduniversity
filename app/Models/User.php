<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'institution_id', 'phone', 'email', 'password', 'status',
    'must_change_password', 'two_factor_secret', 'two_factor_recovery_codes',
    'phone_verified_at', 'email_verified_at', 'last_login_at',
])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasUlids, Notifiable;

    public $incrementing = false;

    protected $keyType = 'string';

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function profile(): HasOne
    {
        return $this->hasOne(UserProfile::class);
    }

    public function userRoles(): HasMany
    {
        return $this->hasMany(UserRole::class);
    }

    /**
     * Currently-active role grants (within starts_on/ends_on window).
     * Use userRoles() for the full grant history including expired grants.
     */
    public function roles(): BelongsToMany
    {
        $today = now()->toDateString();

        return $this->belongsToMany(Role::class, 'user_roles')
            ->withPivot(['campus_id', 'department_id', 'starts_on', 'ends_on'])
            ->where(function ($q) use ($today) {
                $q->whereNull('user_roles.starts_on')->orWhereDate('user_roles.starts_on', '<=', $today);
            })
            ->where(function ($q) use ($today) {
                $q->whereNull('user_roles.ends_on')->orWhereDate('user_roles.ends_on', '>=', $today);
            })
            ->withTimestamps();
    }

    public function campusAssignments(): HasMany
    {
        return $this->hasMany(UserCampusAssignment::class);
    }

    public function campuses(): BelongsToMany
    {
        return $this->belongsToMany(Campus::class, 'user_campus_assignments')
            ->withPivot('access_level')
            ->withTimestamps();
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(UserSession::class);
    }

    public function loginHistories(): HasMany
    {
        return $this->hasMany(LoginHistory::class);
    }

    public function verifications(): HasMany
    {
        return $this->hasMany(UserVerification::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /** @var array<string, bool> Per-request memoization for role/permission checks. */
    private array $roleCheckCache = [];

    private array $permissionCheckCache = [];

    /**
     * Active (in-window) role grants with the role eager-loaded.
     *
     * @return \Illuminate\Support\Collection<int, UserRole>
     */
    public function activeGrants(): \Illuminate\Support\Collection
    {
        return $this->userRoles()
            ->with('role.permissions')
            ->get()
            ->filter(fn (UserRole $ur) => $ur->isActive() && $ur->role !== null)
            ->values();
    }

    public function hasRole(string $key): bool
    {
        return $this->roleCheckCache[$key] ??= $this->activeGrants()
            ->contains(fn (UserRole $ur) => $ur->role->key === $key);
    }

    public function hasPermission(string $key): bool
    {
        if (array_key_exists($key, $this->permissionCheckCache)) {
            return $this->permissionCheckCache[$key];
        }

        if ($this->hasRole('super_admin')) {
            return $this->permissionCheckCache[$key] = true;
        }

        return $this->permissionCheckCache[$key] = $this->activeGrants()
            ->contains(fn (UserRole $ur) => $ur->role->permissions->contains('key', $key));
    }

    /** Drop memoized authz results (call after mutating grants in-request). */
    public function flushAuthzCache(): void
    {
        $this->roleCheckCache = [];
        $this->permissionCheckCache = [];
        $this->unsetRelation('userRoles');
    }

    /**
     * Campus IDs this user may access: explicit assignments plus
     * campus-scoped role grants. Empty result means no campus access
     * (institution-wide roles resolve separately via scope service).
     */
    public function accessibleCampusIds(): array
    {
        $fromAssignments = $this->campusAssignments()->pluck('campus_id')->all();

        $fromRoles = $this->userRoles()
            ->whereNotNull('campus_id')
            ->get()
            ->filter(fn (UserRole $ur) => $ur->isActive())
            ->pluck('campus_id')
            ->all();

        return array_values(array_unique(array_merge($fromAssignments, $fromRoles)));
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'must_change_password' => 'boolean',
            'two_factor_recovery_codes' => 'array',
            'password' => 'hashed',
        ];
    }
}
