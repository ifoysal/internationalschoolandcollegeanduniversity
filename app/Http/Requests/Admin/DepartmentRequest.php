<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DepartmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $department = $this->route('department');

        return [
            'campus_id' => ['required', Rule::exists('campuses', 'id')->where('institution_id', $this->user()->institution_id)],
            'faculty_id' => ['nullable', 'exists:faculties,id'],
            'code' => [
                'required', 'string', 'max:30',
                Rule::unique('departments', 'code')
                    ->where('campus_id', $this->input('campus_id'))
                    ->ignore($department?->id),
            ],
            'name_en' => ['required', 'string', 'max:191'],
            'name_bn' => ['nullable', 'string', 'max:191'],
        ];
    }
}
