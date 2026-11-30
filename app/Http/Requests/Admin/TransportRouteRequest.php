<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransportRouteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $route = $this->route('transportRoute');

        return [
            'campus_id' => ['nullable', 'exists:campuses,id'],
            'code' => [
                'required', 'string', 'max:30',
                Rule::unique('transport_routes', 'code')->where('institution_id', $this->user()?->institution_id)->ignore($route?->id),
            ],
            'name_en' => ['required', 'string', 'max:191'],
            'name_bn' => ['nullable', 'string', 'max:191'],
            'direction' => ['required', Rule::in(['pickup', 'drop', 'both'])],
            'distance_km' => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'monthly_fee' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ];
    }
}
