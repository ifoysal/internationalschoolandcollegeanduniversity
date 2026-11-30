<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BookCopyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $copy = $this->route('copy');
        $ignoreId = $copy?->id;

        return [
            'library_branch_id' => ['required', 'exists:library_branches,id'],
            'accession_no' => [
                'required', 'string', 'max:60',
                Rule::unique('book_copies', 'accession_no')
                    ->where('library_branch_id', $this->input('library_branch_id'))
                    ->ignore($ignoreId),
            ],
            'barcode' => [
                'nullable', 'string', 'max:60',
                Rule::unique('book_copies', 'barcode')->ignore($ignoreId),
            ],
            'status' => ['nullable', Rule::in(['available', 'issued', 'lost', 'damaged', 'in_repair'])],
            'condition' => ['nullable', Rule::in(['new', 'good', 'fair', 'poor'])],
            'acquired_on' => ['nullable', 'date'],
            'price_poisha' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
