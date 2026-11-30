<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BuildingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:191'],
            'code' => [
                'required', 'string', 'max:30',
                Rule::unique('buildings', 'code')
                    ->where('campus_id', $this->route('campus')?->id),
            ],
        ];
    }
}
