<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'library_branch_id' => ['nullable', 'exists:library_branches,id'],
            'category_id' => ['nullable', 'exists:book_categories,id'],
            'publisher_id' => ['nullable', 'exists:book_publishers,id'],
            'cover_image_id' => ['nullable', 'exists:cms_media,id'],
            'title_en' => ['required', 'string', 'max:255'],
            'title_bn' => ['nullable', 'string', 'max:255'],
            'isbn' => ['nullable', 'string', 'max:20'],
            'publication_year' => ['nullable', 'integer', 'min:1000', 'max:2100'],
            'edition' => ['nullable', 'string', 'max:20'],
            'language' => ['nullable', 'string', 'max:10'],
            'pages' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'description_en' => ['nullable', 'string', 'max:10000'],
            'description_bn' => ['nullable', 'string', 'max:10000'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'author_ids' => ['nullable', 'array'],
            'author_ids.*' => ['exists:book_authors,id'],
        ];
    }
}
