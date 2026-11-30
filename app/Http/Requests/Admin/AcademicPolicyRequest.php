<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AcademicPolicyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $kind = $this->route('kind'); // 'promotion' | 'graduation'

        $rules = [
            'program_id' => ['required', 'exists:programs,id'],
            'name' => ['required', 'string', 'max:191'],
            'effective_from' => ['nullable', 'date'],
        ];

        if ($kind === 'promotion') {
            $rules['min_attendance_pct'] = ['nullable', 'numeric', 'min:0', 'max:100'];
            $rules['min_gpa'] = ['nullable', 'numeric', 'min:0', 'max:10'];
        } else {
            $rules['min_cgpa'] = ['nullable', 'numeric', 'min:0', 'max:10'];
            $rules['min_credits'] = ['nullable', 'integer', 'min:0', 'max:1000'];
        }

        return $rules;
    }
}
