<?php

namespace App\Http\Requests\Admin;

use App\Models\AdmissionSession;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdmissionCircularRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $session = $this->route('admissionSession') ?? $this->input('session_id');
        $session = $session instanceof AdmissionSession ? $session : AdmissionSession::find($session);
        $campusId = $session?->campus_id;

        return [
            'program_id' => [
                'required',
                Rule::exists('programs', 'id')->where('campus_id', $campusId),
            ],
            'class_id' => ['nullable', Rule::exists('classes', 'id')->where('program_id', $this->input('program_id'))],
            'seats' => ['nullable', 'integer', 'min:1'],
            'fee_poisha' => ['nullable', 'integer', 'min:0'],
            'rules_text' => ['nullable', 'string'],
            'status' => ['required', Rule::in(['open', 'closed', 'suspended'])],
        ];
    }
}
