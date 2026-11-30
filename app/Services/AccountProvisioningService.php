<?php

namespace App\Services;

use App\Models\Guardian;
use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use App\Models\UserProfile;
use App\Models\UserRole;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Provisions portal accounts for students and guardians: finds or creates
 * the user record, grants the self-service role, and links the domain
 * record (students.user_id / guardians.user_id).
 */
class AccountProvisioningService
{
    /**
     * @param  array{user_id?: ?string, phone?: ?string, email?: ?string, password?: ?string, full_name_en?: ?string}  $data
     * @return array{user: User, created: bool, temp_password: ?string}
     */
    public function provisionStudent(Student $student, array $data): array
    {
        if ($student->user_id !== null) {
            throw ValidationException::withMessages([
                'account' => 'This student already has a portal account.',
            ]);
        }

        $result = $this->provision($data, 'student', $student->institution_id, $data['full_name_en'] ?? $student->profile?->name_en);

        $student->forceFill(['user_id' => $result['user']->id])->save();

        return $result;
    }

    /**
     * @param  array{user_id?: ?string, phone?: ?string, email?: ?string, password?: ?string, full_name_en?: ?string}  $data
     * @return array{user: User, created: bool, temp_password: ?string}
     */
    public function provisionGuardian(Guardian $guardian, array $data, ?string $institutionId = null): array
    {
        if ($guardian->user_id !== null) {
            throw ValidationException::withMessages([
                'account' => 'This guardian already has a portal account.',
            ]);
        }

        $result = $this->provision($data, 'parent', $institutionId, $data['full_name_en'] ?? $guardian->name);

        $guardian->forceFill(['user_id' => $result['user']->id])->save();

        return $result;
    }

    private function provision(array $data, string $roleKey, ?string $institutionId, ?string $name): array
    {
        // Link an existing user account instead of creating one.
        if (! empty($data['user_id'])) {
            $user = User::query()
                ->where('institution_id', $institutionId)
                ->findOrFail($data['user_id']);

            $this->grantRole($user, $roleKey);

            return ['user' => $user, 'created' => false, 'temp_password' => null];
        }

        $phone = $data['phone'] ?? null;
        $email = $data['email'] ?? null;

        if (! $phone && ! $email) {
            throw ValidationException::withMessages([
                'phone' => 'Provide a phone number or email for the portal account.',
            ]);
        }

        // Reuse an existing user matched by phone/email in this institution.
        $user = User::query()
            ->where('institution_id', $institutionId)
            ->where(fn ($q) => $q
                ->when($phone, fn ($w) => $w->orWhere('phone', $phone))
                ->when($email, fn ($w) => $w->orWhere('email', $email)))
            ->first();

        $tempPassword = null;

        if ($user === null) {
            $tempPassword = $data['password'] ?? Str::random(12);
            $user = User::create([
                'institution_id' => $institutionId,
                'phone' => $phone,
                'email' => $email,
                'password' => Hash::make($tempPassword),
                'status' => 'active',
                'must_change_password' => true,
            ]);
        } else {
            // Fill in a missing identifier on the matched account.
            $user->forceFill(array_filter([
                'phone' => $user->phone ?: $phone,
                'email' => $user->email ?: $email,
            ]))->save();
        }

        if ($name) {
            UserProfile::updateOrCreate(
                ['user_id' => $user->id],
                ['full_name_en' => $name],
            );
        }

        $this->grantRole($user, $roleKey);

        return ['user' => $user, 'created' => $user->wasRecentlyCreated, 'temp_password' => $tempPassword];
    }

    private function grantRole(User $user, string $roleKey): void
    {
        $role = Role::firstOrCreate(
            ['institution_id' => null, 'key' => $roleKey],
            ['name' => ucfirst($roleKey), 'is_system' => true],
        );

        $hasActive = $user->userRoles()
            ->where('role_id', $role->id)
            ->whereNull('ends_on')
            ->exists();

        if (! $hasActive) {
            UserRole::create([
                'user_id' => $user->id,
                'role_id' => $role->id,
                'starts_on' => now()->toDateString(),
            ]);
        }

        $user->flushAuthzCache();
    }
}
