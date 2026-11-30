<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $subject = $this->route('subject');

        return [
            'code' => [
                'required', 'string', 'max:40',
                Rule::unique('subjects', 'code')->ignore($subject?->id),
            ],
            'name_en' => ['required', 'string', 'max:191'],
            'name_bn' => ['nullable', 'string', 'max:191'],
            'subject_category_id' => ['nullable', 'exists:subject_categories,id'],
            'is_credit_based' => ['boolean'],
            'status' => ['required', Rule::in(['active', 'inactive', 'archived'])],
        ];
    }
}
