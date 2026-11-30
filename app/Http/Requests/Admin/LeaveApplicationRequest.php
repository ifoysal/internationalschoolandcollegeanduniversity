<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LeaveApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $institutionId = $this->user()->institution_id;

        return [
            'applicant_user_id' => [
                'required',
                Rule::exists('users', 'id')->where('institution_id', $institutionId),
            ],
            'employee_id' => [
                'nullable',
                Rule::exists('employees', 'id'),
            ],
            'leave_type_id' => ['required', Rule::exists('leave_types', 'id')],
            'from_date' => ['required', 'date'],
            'to_date' => ['required', 'date', 'after_or_equal:from_date'],
            'reason' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
