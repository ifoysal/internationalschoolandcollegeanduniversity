<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TeacherAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $assignment = $this->route('teacherAssignment');
        $institutionId = $this->user()->institution_id;

        return [
            'employee_id' => [
                'required',
                Rule::exists('employees', 'id')->where('campus_id', $this->input('campus_id')),
            ],
            'campus_id' => [
                'required',
                Rule::exists('campuses', 'id')->where('institution_id', $institutionId),
            ],
            'academic_year_id' => [
                'required',
                Rule::exists('academic_years', 'id')->where('institution_id', $institutionId),
            ],
            'class_id' => [
                'required',
                Rule::exists('classes', 'id')->where('campus_id', $this->input('campus_id')),
            ],
            'section_id' => [
                'nullable',
                Rule::exists('sections', 'id')
                    ->where('class_id', $this->input('class_id'))
                    ->where('academic_year_id', $this->input('academic_year_id')),
            ],
            'subject_id' => [
                'required',
                Rule::exists('subjects', 'id'),
            ],
            'role' => ['required', Rule::in(['subject_teacher', 'class_teacher', 'co_teacher', 'assistant'])],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ];
    }
}
