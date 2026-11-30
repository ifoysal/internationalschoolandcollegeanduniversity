<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class CmsPageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('website.pages.create')
            || $this->user()?->hasPermission('website.pages.update');
    }

    public function rules(): array
    {
        return [
            'type' => ['required', 'string', 'max:40'],
            'parent_id' => ['nullable', 'string', 'exists:cms_pages,id'],
            'slug' => ['nullable', 'string', 'max:180', 'unique:cms_pages,slug,'.($this->route('page')?->id ?? 'NULL')],
            'title_en' => ['required', 'string', 'max:255'],
            'title_bn' => ['nullable', 'string', 'max:255'],
            'excerpt_en' => ['nullable', 'string', 'max:2000'],
            'excerpt_bn' => ['nullable', 'string', 'max:2000'],
            'body_en' => ['nullable', 'string'],
            'body_bn' => ['nullable', 'string'],
            'template' => ['nullable', 'string', 'max:60'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'status' => ['required', 'in:draft,pending_review,approved,scheduled,published,archived,rejected'],
            'published_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:published_at'],
            'seo_title_en' => ['nullable', 'string', 'max:255'],
            'seo_title_bn' => ['nullable', 'string', 'max:255'],
            'seo_description_en' => ['nullable', 'string', 'max:500'],
            'seo_description_bn' => ['nullable', 'string', 'max:500'],
            'cover_image_id' => ['nullable', 'string', 'exists:cms_media,id'],
            'campus_id' => ['nullable', 'string', 'exists:campuses,id'],
            'education_level_id' => ['nullable', 'string', 'exists:education_levels,id'],
        ];
    }
}
