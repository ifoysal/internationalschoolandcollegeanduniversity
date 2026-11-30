<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BookIssueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'library_membership_id' => ['required', 'exists:library_memberships,id'],
            'book_copy_id' => ['required', 'exists:book_copies,id'],
            'due_at' => ['required', 'date', 'after:now'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $copy = \App\Models\BookCopy::find($this->input('book_copy_id'));
            $membership = \App\Models\LibraryMembership::find($this->input('library_membership_id'));

            if ($copy && $copy->status !== 'available') {
                $validator->errors()->add('book_copy_id', 'This copy is not available for issue.');
            }
            if ($membership && $membership->status !== 'active') {
                $validator->errors()->add('library_membership_id', 'This membership is not active.');
            }
            if ($copy && $membership && $copy->library_branch_id !== $membership->library_branch_id) {
                $validator->errors()->add('book_copy_id', 'Copy and membership belong to different branches.');
            }
        });
    }
}
