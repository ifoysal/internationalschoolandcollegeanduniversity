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

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles')
            ->withPivot(['campus_id', 'department_id', 'starts_on', 'ends_on'])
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

    public function hasRole(string $key): bool
    {
        return $this->userRoles()
            ->whereHas('role', fn ($q) => $q->where('key', $key))
            ->get()
            ->contains(fn (UserRole $ur) => $ur->isActive());
    }

    public function hasPermission(string $key): bool
    {
        if ($this->hasRole('super_admin')) {
            return true;
        }

        return $this->userRoles()
            ->whereHas('role.permissions', fn ($q) => $q->where('key', $key))
            ->get()
            ->contains(fn (UserRole $ur) => $ur->isActive());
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
