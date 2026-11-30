<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CmsEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('website.events.manage');
    }

    public function rules(): array
    {
        return [
            'title_en' => ['required', 'string', 'max:191'],
            'title_bn' => ['nullable', 'string', 'max:191'],
            'description_en' => ['nullable', 'string'],
            'description_bn' => ['nullable', 'string'],
            'venue_en' => ['nullable', 'string', 'max:191'],
            'venue_bn' => ['nullable', 'string', 'max:191'],
            'event_type' => ['nullable', 'string', 'max:40'],
            'campus_id' => ['nullable', Rule::exists('campuses', 'id')],
            'cover_image_id' => ['nullable', Rule::exists('cms_media', 'id')],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'status' => ['required', Rule::in(['draft', 'pending', 'published', 'archived'])],
            'published_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date'],
        ];
    }
}
