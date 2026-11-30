<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExamSubjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $exam = $this->route('exam');

        return [
            'subject_id' => [
                'required',
                Rule::exists('subjects', 'id'),
                Rule::unique('exam_subjects', 'subject_id')->where('exam_id', $exam?->id),
            ],
            'scheduled_at' => ['nullable', 'date'],
            'room_id' => ['nullable', Rule::exists('rooms', 'id')],
        ];
    }
}
