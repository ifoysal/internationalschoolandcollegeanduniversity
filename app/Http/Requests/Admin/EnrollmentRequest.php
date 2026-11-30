<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EnrollmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $enrollment = $this->route('enrollment');

        return [
            'student_id' => ['required', 'exists:students,id'],
            'campus_id' => ['required', Rule::exists('campuses', 'id')->where('institution_id', $this->user()->institution_id)],
            'academic_year_id' => ['required', Rule::exists('academic_years', 'id')->where('institution_id', $this->user()->institution_id)],
            'program_id' => ['required', 'exists:programs,id'],
            'class_id' => ['required', 'exists:classes,id'],
            'section_id' => ['nullable', 'exists:sections,id'],
            'roll_no' => ['nullable', 'string', 'max:40'],
            'curriculum_version_id' => ['nullable', 'exists:curriculum_versions,id'],
            'status' => ['required', Rule::in(['active', 'promoted', 'retained', 'transferred', 'withdrawn', 'graduated'])],
            'started_on' => ['required', 'date'],
            'ended_on' => ['nullable', 'date', 'after_or_equal:started_on'],
        ];
    }
}
