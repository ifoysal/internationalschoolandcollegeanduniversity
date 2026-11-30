<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CmsGalleryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('website.manage');
    }

    public function rules(): array
    {
        return [
            'title_en' => ['required', 'string', 'max:191'],
            'title_bn' => ['nullable', 'string', 'max:191'],
            'description_en' => ['nullable', 'string', 'max:2000'],
            'description_bn' => ['nullable', 'string', 'max:2000'],
            'cover_image_id' => ['nullable', Rule::exists('cms_media', 'id')],
            'campus_id' => ['nullable', Rule::exists('campuses', 'id')],
        ];
    }
}
