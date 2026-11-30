<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $section = $this->route('section');
        $classId = $this->input('class_id', $section?->class_id);
        $yearId = $this->input('academic_year_id', $section?->academic_year_id);

        return [
            'class_id' => ['required', 'exists:classes,id'],
            'academic_year_id' => ['required', Rule::exists('academic_years', 'id')->where('institution_id', $this->user()->institution_id)],
            'name' => [
                'required', 'string', 'max:40',
                Rule::unique('sections', 'name')
                    ->where('class_id', $classId)
                    ->where('academic_year_id', $yearId)
                    ->ignore($section?->id),
            ],
            'shift_id' => ['nullable', 'exists:shifts,id'],
            'room_id' => ['nullable', 'exists:rooms,id'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:500'],
            'status' => ['required', Rule::in(['active', 'inactive', 'archived'])],
        ];
    }
}
