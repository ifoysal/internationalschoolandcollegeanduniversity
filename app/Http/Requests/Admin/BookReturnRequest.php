<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BookReturnRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'condition_on_return' => ['nullable', Rule::in(['new', 'good', 'fair', 'poor', 'damaged'])],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
