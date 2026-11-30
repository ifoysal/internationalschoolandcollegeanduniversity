<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AnnouncementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $announcement = $this->route('announcement');

        return [
            'campus_id' => ['nullable', 'exists:campuses,id'],
            'academic_year_id' => ['nullable', 'exists:academic_years,id'],
            'cover_image_id' => ['nullable', Rule::exists('cms_media', 'id')],
            'type' => ['required', Rule::in(['notice', 'news', 'event', 'circular'])],
            'title' => ['required', 'string', 'max:191'],
            'title_bn' => ['nullable', 'string', 'max:191'],
            'body' => ['required', 'string', 'max:10000'],
            'body_bn' => ['nullable', 'string', 'max:10000'],
            'status' => ['required', Rule::in(['draft', 'published', 'archived'])],
            'published_at' => ['nullable', 'date'],
        ];
    }
}
