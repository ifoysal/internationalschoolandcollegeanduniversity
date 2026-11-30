<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class CmsMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('website.media.manage');
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,gif,svg,pdf', 'max:10240'],
            'kind' => ['nullable', 'in:image,document'],
            'alt_en' => ['nullable', 'string', 'max:255'],
            'alt_bn' => ['nullable', 'string', 'max:255'],
            'caption_en' => ['nullable', 'string', 'max:1000'],
            'caption_bn' => ['nullable', 'string', 'max:1000'],
            'credit' => ['nullable', 'string', 'max:255'],
        ];
    }
}
