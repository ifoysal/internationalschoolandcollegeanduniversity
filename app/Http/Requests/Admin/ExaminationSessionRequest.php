<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExaminationSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $institutionId = $this->user()->institution_id;
        $session = $this->route('examinationSession');

        return [
            'campus_id' => [
                'required',
                Rule::exists('campuses', 'id')->where('institution_id', $institutionId),
            ],
            'academic_year_id' => [
                'required',
                Rule::exists('academic_years', 'id')->where('institution_id', $institutionId),
            ],
            'term_id' => [
                'required',
                Rule::exists('academic_terms', 'id')->where('academic_year_id', $this->input('academic_year_id')),
            ],
            'name' => ['required', 'string', 'max:191'],
            'status' => ['required', Rule::in(['draft', 'open', 'closed'])],
        ];
    }
}
