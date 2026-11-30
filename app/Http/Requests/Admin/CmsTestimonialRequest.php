<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CmsTestimonialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('website.manage');
    }

    public function rules(): array
    {
        return [
            'person_name' => ['required', 'string', 'max:191'],
            'role' => ['nullable', 'string', 'max:191'],
            'quote_en' => ['required', 'string'],
            'quote_bn' => ['nullable', 'string'],
            'photo_id' => ['nullable', Rule::exists('cms_media', 'id')],
            'is_verified' => ['nullable', 'boolean'],
            'status' => ['required', Rule::in(['draft', 'published', 'archived'])],
            'published_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date'],
        ];
    }
}
