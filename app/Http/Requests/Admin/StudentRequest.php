<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $student = $this->route('student');

        return [
            'student_no' => [
                'required', 'string', 'max:40',
                Rule::unique('students', 'student_no')
                    ->where('institution_id', $this->user()->institution_id)
                    ->ignore($student?->id),
            ],
            'status' => ['required', Rule::in(['applicant', 'active', 'suspended', 'withdrawn', 'graduated', 'transferred'])],
            'admitted_on' => ['nullable', 'date'],
            'name_en' => ['required', 'string', 'max:191'],
            'name_bn' => ['nullable', 'string', 'max:191'],
            'father_name' => ['nullable', 'string', 'max:191'],
            'mother_name' => ['nullable', 'string', 'max:191'],
            'dob' => ['nullable', 'date', 'before:today'],
            'gender' => ['nullable', Rule::in(['male', 'female', 'other'])],
            'birth_reg_no' => ['nullable', 'string', 'max:60'],
            'nid_no' => ['nullable', 'string', 'max:30'],
            'blood_group' => ['nullable', Rule::in(['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'])],
            'nationality' => ['nullable', 'string', 'max:60'],
        ];
    }
}
