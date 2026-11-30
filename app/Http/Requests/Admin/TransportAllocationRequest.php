<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransportAllocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $allocation = $this->route('allocation');

        return [
            'student_id' => [
                Rule::requiredIf(! $allocation),
                'nullable', 'exists:students,id',
            ],
            'transport_route_id' => ['required', 'exists:transport_routes,id'],
            'transport_stop_id' => ['required', 'exists:transport_stops,id'],
            'vehicle_id' => ['nullable', 'exists:vehicles,id'],
            'allocated_on' => ['required', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:allocated_on'],
            'monthly_fee' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', Rule::in(['active', 'suspended', 'ended'])],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $stopId = $this->input('transport_stop_id');
            $routeId = $this->input('transport_route_id');
            if ($stopId && $routeId
                && ! \App\Models\TransportRouteStop::where('transport_route_id', $routeId)
                    ->where('transport_stop_id', $stopId)->exists()) {
                $validator->errors()->add('transport_stop_id', 'This stop is not on the selected route.');
            }
        });
    }
}
