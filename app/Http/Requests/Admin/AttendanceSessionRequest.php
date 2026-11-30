<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AttendanceSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $institutionId = $this->user()->institution_id;

        return [
            'campus_id' => [
                'required',
                Rule::exists('campuses', 'id')->where('institution_id', $institutionId),
            ],
            'section_id' => ['required', 'string'],
            'subject_id' => ['nullable', Rule::exists('subjects', 'id')],
            'session_date' => ['required', 'date'],
            'employee_id' => ['nullable', 'string'],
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
                return;
            }

            if ($this->filled('employee_id')) {
                $ok = \App\Models\Employee::whereKey($this->input('employee_id'))
                    ->where('campus_id', $this->input('campus_id'))->exists();
                if (! $ok) {
                    $v->errors()->add('employee_id', 'The selected employee does not belong to this campus.');
                }
            }
        });
    }
}
