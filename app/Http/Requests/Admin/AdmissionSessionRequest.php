<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdmissionSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'academic_year_id' => [
                'required',
                Rule::exists('academic_years', 'id')->where('institution_id', $this->user()->institution_id),
            ],
            'campus_id' => [
                'required',
                Rule::exists('campuses', 'id')->where('institution_id', $this->user()->institution_id),
            ],
            'name' => [
                'required', 'string', 'max:191',
                Rule::unique('admission_sessions', 'name')
                    ->where('academic_year_id', $this->input('academic_year_id'))
                    ->where('campus_id', $this->input('campus_id'))
                    ->ignore($this->route('admissionSession')?->id),
            ],
            'opens_on' => ['nullable', 'date'],
            'closes_on' => ['nullable', 'date', 'after_or_equal:opens_on'],
            'status' => ['required', Rule::in(['draft', 'open', 'closed'])],
        ];
    }
}
