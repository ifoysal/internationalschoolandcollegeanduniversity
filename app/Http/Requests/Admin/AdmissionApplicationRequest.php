<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdmissionApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'circular_id' => ['required', Rule::exists('admission_circulars', 'id')],
            'applicant_name' => ['required', 'string', 'max:191'],
            'applicant_dob' => ['nullable', 'date'],
            'guardian_name' => ['nullable', 'string', 'max:191'],
            'guardian_phone' => ['required', 'string', 'max:30'],
        ];
    }
}
