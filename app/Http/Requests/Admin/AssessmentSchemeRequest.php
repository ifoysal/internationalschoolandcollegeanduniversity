<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssessmentSchemeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'curriculum_version_id' => ['required', 'exists:curriculum_versions,id'],
            'name' => ['required', 'string', 'max:191'],
            'components' => ['nullable', 'array', 'max:20'],
            'components.*.name' => ['required_with:components', 'string', 'max:191'],
            'components.*.type' => ['required_with:components', Rule::in(['exam', 'quiz', 'assignment', 'attendance', 'presentation', 'other'])],
            'components.*.max_marks' => ['required_with:components', 'numeric', 'min:0', 'max:10000'],
            'components.*.pass_marks' => ['nullable', 'numeric', 'min:0'],
            'components.*.weight' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];
    }
}
