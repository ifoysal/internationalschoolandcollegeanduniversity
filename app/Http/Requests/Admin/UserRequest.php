<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $user = $this->route('user');
        $creating = $user === null;

        return [
            'phone' => [
                'nullable', 'string', 'max:30',
                Rule::unique('users', 'phone')->ignore($user?->id),
            ],
            'email' => [
                'nullable', 'string', 'email', 'max:191',
                Rule::unique('users', 'email')->ignore($user?->id),
            ],
            'password' => [
                $creating ? 'required' : 'nullable',
                'string',
                Password::min(8),
            ],
            'full_name_en' => ['required', 'string', 'max:191'],
            'full_name_bn' => ['nullable', 'string', 'max:191'],
            'gender' => ['nullable', Rule::in(['male', 'female', 'other'])],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'preferred_locale' => ['nullable', Rule::in(['en', 'bn'])],
            'status' => ['required', Rule::in(['active', 'suspended', 'disabled'])],
            'role_ids' => ['nullable', 'array'],
            'role_ids.*' => ['ulid', 'exists:roles,id'],
            'campus_ids' => ['nullable', 'array'],
            'campus_ids.*' => ['ulid', 'exists:campuses,id'],
            'campus_access_level' => ['nullable', Rule::in(['member', 'manager', 'admin'])],
        ];
    }
}
