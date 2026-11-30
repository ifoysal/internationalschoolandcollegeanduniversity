<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VehicleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $vehicle = $this->route('vehicle');

        return [
            'campus_id' => ['nullable', 'exists:campuses,id'],
            'vehicle_no' => [
                'required', 'string', 'max:30',
                Rule::unique('vehicles', 'vehicle_no')->where('institution_id', $this->user()?->institution_id)->ignore($vehicle?->id),
            ],
            'type' => ['required', Rule::in(['bus', 'minibus', 'van', 'car', 'tempo', 'other'])],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:200'],
            'registration_no' => ['nullable', 'string', 'max:40'],
            'make_model' => ['nullable', 'string', 'max:120'],
            'color' => ['nullable', 'string', 'max:30'],
            'insurance_expiry_on' => ['nullable', 'date'],
            'fitness_expiry_on' => ['nullable', 'date'],
            'status' => ['required', Rule::in(['active', 'inactive', 'maintenance', 'retired'])],
        ];
    }
}
