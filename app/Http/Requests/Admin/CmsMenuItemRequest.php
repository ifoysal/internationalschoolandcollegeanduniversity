<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CmsMenuItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('website.menus.manage');
    }

    public function rules(): array
    {
        return [
            'parent_id' => ['nullable', 'string', 'exists:cms_menu_items,id'],
            'label_en' => ['required', 'string', 'max:120'],
            'label_bn' => ['nullable', 'string', 'max:120'],
            'link_type' => ['required', 'in:route,url,page'],
            'route_name' => [
                Rule::requiredIf($this->input('link_type') === 'route'),
                'nullable', 'string', 'max:120',
            ],
            'url' => [
                Rule::requiredIf($this->input('link_type') === 'url'),
                'nullable', 'string', 'max:500',
                'regex:/^(\/|https?:\/\/)/',
            ],
            'cms_page_id' => [
                Rule::requiredIf($this->input('link_type') === 'page'),
                'nullable', 'string', 'exists:cms_pages,id',
            ],
            'target' => ['nullable', 'in:_self,_blank'],
            'is_visible' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ];
    }
}
