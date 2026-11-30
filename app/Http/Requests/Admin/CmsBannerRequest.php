<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CmsBannerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('website.manage');
    }

    public function rules(): array
    {
        return [
            'placement' => ['required', Rule::in(['home_hero', 'home_top', 'home_bottom', 'sidebar', 'page_top'])],
            'title_en' => ['nullable', 'string', 'max:191'],
            'title_bn' => ['nullable', 'string', 'max:191'],
            'subtitle_en' => ['nullable', 'string', 'max:191'],
            'subtitle_bn' => ['nullable', 'string', 'max:191'],
            'body_en' => ['nullable', 'string', 'max:2000'],
            'body_bn' => ['nullable', 'string', 'max:2000'],
            'image_desktop_id' => ['nullable', Rule::exists('cms_media', 'id')],
            'image_mobile_id' => ['nullable', Rule::exists('cms_media', 'id')],
            'cta_label_en' => ['nullable', 'string', 'max:100'],
            'cta_label_bn' => ['nullable', 'string', 'max:100'],
            'cta_url' => ['nullable', 'string', 'max:500', 'regex:/^(\/|https?:\/\/|#)/'],
            'alt_en' => ['nullable', 'string', 'max:255'],
            'alt_bn' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_visible' => ['nullable', 'boolean'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'campus_id' => ['nullable', Rule::exists('campuses', 'id')],
            'education_level_id' => ['nullable', Rule::exists('education_levels', 'id')],
        ];
    }
}
