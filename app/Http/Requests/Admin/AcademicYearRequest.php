<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AcademicYearRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $year = $this->route('academicYear');

        return [
            'name' => [
                'required', 'string', 'max:100',
                Rule::unique('academic_years', 'name')
                    ->where('institution_id', $this->user()->institution_id)
                    ->ignore($year?->id),
            ],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after:starts_on'],
            'status' => ['required', Rule::in(['planned', 'open', 'closed', 'archived'])],
            'terms' => ['nullable', 'array', 'max:12'],
            'terms.*.name' => ['required_with:terms', 'string', 'max:100'],
            'terms.*.kind' => ['nullable', Rule::in(['term', 'semester', 'trimester'])],
            'terms.*.starts_on' => ['nullable', 'date'],
            'terms.*.ends_on' => ['nullable', 'date', 'after_or_equal:terms.*.starts_on'],
            'terms.*.sequence' => ['nullable', 'integer', 'min:1', 'max:99'],
        ];
    }
}
