<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProgramRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $program = $this->route('program');

        return [
            'campus_id' => ['required', Rule::exists('campuses', 'id')->where('institution_id', $this->user()->institution_id)],
            'department_id' => ['nullable', 'exists:departments,id'],
            'education_level_id' => ['required', 'exists:education_levels,id'],
            'curriculum_version_id' => ['nullable', 'exists:curriculum_versions,id'],
            'code' => [
                'required', 'string', 'max:40',
                Rule::unique('programs', 'code')
                    ->where('campus_id', $this->input('campus_id'))
                    ->ignore($program?->id),
            ],
            'name_en' => ['required', 'string', 'max:191'],
            'name_bn' => ['nullable', 'string', 'max:191'],
            'duration_terms' => ['nullable', 'integer', 'min:1', 'max:20'],
            'total_credits' => ['nullable', 'integer', 'min:0', 'max:500'],
            'status' => ['required', Rule::in(['active', 'inactive', 'suspended'])],
        ];
    }
}
