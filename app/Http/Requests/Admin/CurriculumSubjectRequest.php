<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CurriculumSubjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $version = $this->route('version');

        return [
            'subject_id' => [
                'required', 'exists:subjects,id',
                Rule::unique('curriculum_subjects', 'subject_id')
                    ->where('curriculum_version_id', $version->id)
                    ->where('education_level_id', $this->input('education_level_id')),
            ],
            'education_level_id' => ['required', 'exists:education_levels,id'],
            'is_compulsory' => ['boolean'],
            'credit_hours' => ['nullable', 'numeric', 'min:0', 'max:50'],
            'full_marks' => ['nullable', 'numeric', 'min:0', 'max:1000'],
        ];
    }
}
