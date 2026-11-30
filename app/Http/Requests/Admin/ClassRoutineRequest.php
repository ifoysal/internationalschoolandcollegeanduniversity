<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ClassRoutineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $institutionId = $this->user()->institution_id;
        $routine = $this->route('classRoutine');

        return [
            'campus_id' => [
                'required',
                Rule::exists('campuses', 'id')->where('institution_id', $institutionId),
            ],
            'academic_year_id' => [
                'required',
                Rule::exists('academic_years', 'id')->where('institution_id', $institutionId),
            ],
            'section_id' => ['required', 'string'],
            'name' => ['required', 'string', 'max:191'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }
            $section = \App\Models\Section::with('class')->find($this->input('section_id'));
            if (! $section || $section->class?->campus_id !== $this->input('campus_id')) {
                $v->errors()->add('section_id', 'The selected section does not belong to this campus.');
            }
            if ($section && (string) $section->academic_year_id !== (string) $this->input('academic_year_id')) {
                $v->errors()->add('section_id', 'The selected section is not part of this academic year.');
            }
        });
    }
}
