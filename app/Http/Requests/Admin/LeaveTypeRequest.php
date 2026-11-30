<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LeaveTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $type = $this->route('leaveType');
        $institutionId = $this->user()->institution_id;

        return [
            'campus_id' => [
                'nullable',
                Rule::exists('campuses', 'id')->where('institution_id', $institutionId),
            ],
            'code' => [
                'required', 'string', 'max:30',
                Rule::unique('leave_types', 'code')
                    ->where('campus_id', $this->input('campus_id') ?? '')
                    ->ignore($type?->id),
            ],
            'name_en' => ['required', 'string', 'max:191'],
            'name_bn' => ['nullable', 'string', 'max:191'],
            'is_paid' => ['nullable', 'boolean'],
            'max_days' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
