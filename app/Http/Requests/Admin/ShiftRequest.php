<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ShiftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $shift = $this->route('shift');

        return [
            'campus_id' => ['required', Rule::exists('campuses', 'id')->where('institution_id', $this->user()->institution_id)],
            'name' => [
                'required', 'string', 'max:60',
                Rule::unique('shifts', 'name')
                    ->where('campus_id', $this->input('campus_id'))
                    ->ignore($shift?->id),
            ],
            'starts_at' => ['nullable', 'date_format:H:i'],
            'ends_at' => ['nullable', 'date_format:H:i', 'after:starts_at'],
        ];
    }
}
