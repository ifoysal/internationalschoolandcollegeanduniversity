<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DesignationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $designation = $this->route('designation');

        return [
            'code' => [
                'required', 'string', 'max:30', 'alpha_dash',
                Rule::unique('designations', 'code')->ignore($designation?->id),
            ],
            'name_en' => ['required', 'string', 'max:191'],
            'name_bn' => ['nullable', 'string', 'max:191'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ];
    }
}
