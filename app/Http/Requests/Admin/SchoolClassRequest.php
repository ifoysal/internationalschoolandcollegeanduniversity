<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SchoolClassRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $class = $this->route('class');

        return [
            'campus_id' => ['required', Rule::exists('campuses', 'id')->where('institution_id', $this->user()->institution_id)],
            'program_id' => ['required', 'exists:programs,id'],
            'education_level_id' => ['required', 'exists:education_levels,id'],
            'name_en' => [
                'required', 'string', 'max:191',
                Rule::unique('classes', 'name_en')
                    ->where('program_id', $this->input('program_id'))
                    ->ignore($class?->id),
            ],
            'name_bn' => ['nullable', 'string', 'max:191'],
            'sequence' => ['required', 'integer', 'min:1', 'max:99'],
        ];
    }
}
