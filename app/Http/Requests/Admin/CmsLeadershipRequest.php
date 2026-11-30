<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CmsLeadershipRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('website.manage');
    }

    public function rules(): array
    {
        return [
            'person_name' => ['required', 'string', 'max:191'],
            'designation_en' => ['required', 'string', 'max:191'],
            'designation_bn' => ['nullable', 'string', 'max:191'],
            'intro_en' => ['nullable', 'string', 'max:2000'],
            'intro_bn' => ['nullable', 'string', 'max:2000'],
            'message_en' => ['nullable', 'string'],
            'message_bn' => ['nullable', 'string'],
            'photo_id' => ['nullable', Rule::exists('cms_media', 'id')],
            'page_slug' => ['nullable', 'string', 'max:180'],
            'status' => ['required', Rule::in(['draft', 'published', 'archived'])],
            'published_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date'],
        ];
    }
}
