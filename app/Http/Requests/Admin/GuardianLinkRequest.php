<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardianLinkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'guardian_name' => ['required', 'string', 'max:191'],
            'guardian_phone' => ['required', 'string', 'max:30'],
            'guardian_email' => ['nullable', 'email', 'max:191'],
            'guardian_occupation' => ['nullable', 'string', 'max:191'],
            'relation' => ['required', Rule::in(['father', 'mother', 'guardian', 'brother', 'sister', 'other'])],
            'is_primary' => ['boolean'],
            'is_emergency' => ['boolean'],
            'can_pay' => ['boolean'],
        ];
    }
}
