<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RoutinePeriodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $routine = $this->route('classRoutine');

        return [
            'weekday' => ['required', 'integer', 'min:1', 'max:7'],
            'period_no' => ['required', 'integer', 'min:1', 'max:12'],
            'subject_id' => ['nullable', Rule::exists('subjects', 'id')],
            'employee_id' => ['nullable', 'string'],
            'room_id' => ['nullable', 'string'],
            'starts_at' => ['nullable', 'date_format:H:i'],
            'ends_at' => ['nullable', 'date_format:H:i', 'after:starts_at'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }
            $routine = $this->route('classRoutine');

            $exists = \App\Models\RoutinePeriod::where('routine_id', $routine->id)
                ->where('weekday', $this->input('weekday'))
                ->where('period_no', $this->input('period_no'))
                ->exists();
            if ($exists) {
                $v->errors()->add('period_no', 'A period already occupies this slot.');
            }
            if ($this->filled('employee_id')) {
                $ok = \App\Models\Employee::whereKey($this->input('employee_id'))
                    ->where('campus_id', $routine->campus_id)->exists();
                if (! $ok) {
                    $v->errors()->add('employee_id', 'Employee does not belong to this campus.');
                }
            }
            if ($this->filled('room_id')) {
                $ok = \App\Models\Room::whereKey($this->input('room_id'))
                    ->whereHas('building', fn ($q) => $q->where('campus_id', $routine->campus_id))->exists();
                if (! $ok) {
                    $v->errors()->add('room_id', 'Room does not belong to this campus.');
                }
            }
        });
    }
}
