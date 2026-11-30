<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CmsFaqRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('website.manage');
    }

    public function rules(): array
    {
        return [
            'question_en' => ['required', 'string', 'max:500'],
            'question_bn' => ['nullable', 'string', 'max:500'],
            'answer_en' => ['required', 'string'],
            'answer_bn' => ['nullable', 'string'],
            'scope_type' => ['nullable', 'string', 'max:40'],
            'scope_id' => ['nullable', 'string', 'max:26'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_visible' => ['nullable', 'boolean'],
            'status' => ['required', Rule::in(['draft', 'published', 'archived'])],
        ];
    }
}
