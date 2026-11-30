<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $employee = $this->route('employee');
        $institutionId = $this->user()->institution_id;

        return [
            'user_id' => [
                'nullable',
                Rule::exists('users', 'id')->where('institution_id', $institutionId),
            ],
            'campus_id' => [
                'required',
                Rule::exists('campuses', 'id')->where('institution_id', $institutionId),
            ],
            'department_id' => [
                'nullable',
                Rule::exists('departments', 'id')
                    ->where('campus_id', $this->input('campus_id')),
            ],
            'designation_id' => [
                'nullable',
                Rule::exists('designations', 'id')->whereNull('deleted_at'),
            ],
            'employee_no' => [
                'required', 'string', 'max:40',
                Rule::unique('employees', 'employee_no')->ignore($employee?->id),
            ],
            'joined_on' => ['nullable', 'date'],
            'status' => ['required', Rule::in(['active', 'inactive', 'resigned', 'terminated'])],
        ];
    }
}
