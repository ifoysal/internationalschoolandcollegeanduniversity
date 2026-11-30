<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GradingScaleVersionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $scale = $this->route('scale');
        $version = $this->route('version');

        return [
            'version' => [
                'required', 'string', 'max:40',
                Rule::unique('grading_scale_versions', 'version')->where('grading_scale_id', $scale->id)->ignore($version?->id),
            ],
            'effective_from' => ['nullable', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'rules' => ['nullable', 'array', 'max:30'],
            'rules.*.min_percent' => ['required_with:rules', 'numeric', 'min:0', 'max:100'],
            'rules.*.max_percent' => ['required_with:rules', 'numeric', 'min:0', 'max:100', 'gte:rules.*.min_percent'],
            'rules.*.letter' => ['required_with:rules', 'string', 'max:5'],
            'rules.*.grade_point' => ['nullable', 'numeric', 'min:0', 'max:10'],
            'rules.*.remark' => ['nullable', 'string', 'max:191'],
        ];
    }
}
