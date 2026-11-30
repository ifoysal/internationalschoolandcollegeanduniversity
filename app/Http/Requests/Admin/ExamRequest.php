<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExamRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $exam = $this->route('exam');
        $session = $this->route('examinationSession');

        return [
            'exam_type_id' => ['required', Rule::exists('exam_types', 'id')],
            'name' => ['required', 'string', 'max:191'],
            'program_id' => [
                'nullable',
                Rule::exists('programs', 'id')
                    ->where('campus_id', $session?->campus_id),
            ],
            'class_id' => [
                'nullable',
                Rule::exists('classes', 'id')
                    ->where('campus_id', $session?->campus_id),
            ],
            'scheme_id' => ['nullable', Rule::exists('assessment_schemes', 'id')],
            'grading_scale_version_id' => [
                'nullable',
                Rule::exists('grading_scale_versions', 'id'),
            ],
            'status' => ['required', Rule::in(['draft', 'scheduled', 'ongoing', 'completed', 'cancelled'])],
        ];
    }
}
