<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class HomepageSectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('website.manage')
            || $this->user()?->hasPermission('website.pages.update');
    }

    public function rules(): array
    {
        return [
            'type' => ['required', 'string', 'max:40'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'title_en' => ['nullable', 'string', 'max:255'],
            'title_bn' => ['nullable', 'string', 'max:255'],
            'subtitle_en' => ['nullable', 'string', 'max:500'],
            'subtitle_bn' => ['nullable', 'string', 'max:500'],
            'body_en' => ['nullable', 'string'],
            'body_bn' => ['nullable', 'string'],
            'data_source' => ['nullable', 'string', 'max:40'],
            'data_config' => ['nullable', 'array'],
            'image_id' => ['nullable', 'string', 'exists:cms_media,id'],
            'cta_label_en' => ['nullable', 'string', 'max:120'],
            'cta_label_bn' => ['nullable', 'string', 'max:120'],
            'cta_url' => ['nullable', 'string', 'max:500', 'regex:/^(\/|https?:\/\/|#)/'],
            'is_visible' => ['nullable', 'boolean'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'campus_id' => ['nullable', 'string', 'exists:campuses,id'],
            'education_level_id' => ['nullable', 'string', 'exists:education_levels,id'],
            'audience' => ['nullable', 'in:all,student,parent,staff,public'],
        ];
    }
}
