<?php

namespace App\Http\Requests\Admin;

use App\Support\Settings;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
                $creating ? 'required_without:email' : 'nullable',
                'string', 'max:30',
                Rule::unique('users', 'phone')->ignore($user?->id),
            ],
            'email' => [
                $creating ? 'required_without:phone' : 'nullable',
                'string', 'email', 'max:191',
                Rule::unique('users', 'email')->ignore($user?->id),
            ],
            'password' => [
                $creating ? 'required' : 'nullable',
                'string',
                Settings::passwordRule($this->user()?->institution_id),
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

    public function after(): array
    {
        return [
            function ($validator) {
                $user = $this->route('user');

                $phone = $this->exists('phone') ? $this->input('phone') : $user?->phone;
                $email = $this->exists('email') ? $this->input('email') : $user?->email;

                // A user must always retain at least one login identifier.
                if (! $phone && ! $email) {
                    $validator->errors()->add('phone', 'A phone number or email address is required.');
                }
            },
        ];
    }
}
