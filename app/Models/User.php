<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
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
    'must_change_password', 'otp_enabled', 'otp_channel',
    'two_factor_secret', 'two_factor_recovery_codes',
    'phone_verified_at', 'email_verified_at', 'last_login_at'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasUlids, Notifiable;

    public $incrementing = false;

    protected $keyType = 'string';

    protected static function booted(): void
    {
        // Tenant scope: authenticated requests only see users of their own
        // institution (NULL institution users are platform-level/shared).
        // Pre-auth lookups (login, password reset) run unscoped. The scope
        // only applies once the guard holds a resolved user: while the
        // session guard is fetching the user it queries this same table,
        // and calling auth()->user() here would recurse infinitely.
        static::addGlobalScope('institution', function (Builder $builder) {
            $guard = auth()->guard();
            if (! $guard->hasUser()) {
                return;
            }

            $institutionId = $guard->user()?->institution_id;
            if ($institutionId !== null) {
                $builder->where(fn (Builder $q) => $q
                    ->where('users.institution_id', $institutionId)
                    ->orWhereNull('users.institution_id'));
            }
        });
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function profile(): HasOne
    {
        return $this->hasOne(UserProfile::class);
    }

    /** Best available human-readable name: profile → email → phone. */
    public function getDisplayNameAttribute(): ?string
    {
        return $this->profile?->full_name_en ?? $this->email ?? $this->phone;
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

    public function departmentAssignments(): HasMany
    {
        return $this->hasMany(UserDepartmentAssignment::class);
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

    /**
     * Active (in-window) role grants. Uses the loaded `userRoles`
     * relation (with role + permissions eager-loaded once per request)
     * so repeated checks do not hit the database.
     *
     * @return \Illuminate\Support\Collection<int, UserRole>
     */
    public function activeGrants(): \Illuminate\Support\Collection
    {
        $this->loadMissing('userRoles.role.permissions');

        return $this->userRoles
            ->filter(fn (UserRole $ur) => $ur->isActive() && $ur->role !== null)
            ->values();
    }

    public function hasRole(string $key): bool
    {
        return $this->activeGrants()
            ->contains(fn (UserRole $ur) => $ur->role->key === $key);
    }

    public function hasPermission(string $key): bool
    {
        if ($this->hasRole('super_admin')) {
            return true;
        }

        return $this->activeGrants()
            ->contains(fn (UserRole $ur) => $ur->role->permissions->contains('key', $key));
    }

    /** Drop memoized authz results (call after mutating grants in-request). */
    public function flushAuthzCache(): void
    {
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
            'otp_enabled' => 'boolean',
            'two_factor_recovery_codes' => 'array',
            'password' => 'hashed'];
    }
}
