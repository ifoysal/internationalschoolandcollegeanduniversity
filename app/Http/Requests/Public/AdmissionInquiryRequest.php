<?php

namespace App\Http\Requests\Public;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdmissionInquiryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:191'],
            'guardian_name' => ['nullable', 'string', 'max:120'],
            'program_id' => ['nullable', Rule::exists('programs', 'id')],
            'campus_id' => ['nullable', Rule::exists('campuses', 'id')],
            'education_level_id' => ['nullable', Rule::exists('education_levels', 'id')],
            'message' => ['nullable', 'string', 'max:2000'],
            'website' => ['nullable', 'string', 'max:0'], // honeypot
        ];
    }
}
