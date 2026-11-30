<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LibraryMembershipRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $membership = $this->route('membership');

        return [
            'library_branch_id' => ['required', 'exists:library_branches,id'],
            'member_type' => ['required', Rule::in(['student', 'staff'])],
            'student_id' => [
                Rule::requiredIf($this->input('member_type') === 'student'),
                'nullable', 'exists:students,id',
            ],
            'user_id' => [
                Rule::requiredIf($this->input('member_type') === 'staff'),
                'nullable', 'exists:users,id',
            ],
            'membership_no' => [
                'required', 'string', 'max:40',
                Rule::unique('library_memberships', 'membership_no')->ignore($membership?->id),
            ],
            'status' => ['required', Rule::in(['active', 'suspended', 'expired'])],
            'issued_on' => ['nullable', 'date'],
            'expires_on' => ['nullable', 'date', 'after_or_equal:issued_on'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
