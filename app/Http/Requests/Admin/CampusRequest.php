<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CampusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $campus = $this->route('campus');

        return [
            'code' => [
                'required', 'string', 'max:30',
                Rule::unique('campuses', 'code')
                    ->where('institution_id', $this->user()->institution_id)
                    ->ignore($campus?->id),
            ],
            'name_en' => ['required', 'string', 'max:191'],
            'name_bn' => ['nullable', 'string', 'max:191'],
            'type' => ['required', Rule::in(['school', 'college', 'university', 'mixed'])],
            'address' => ['nullable', 'string', 'max:1000'],
            'phone' => ['nullable', 'string', 'max:30'],
            'cover_image_id' => ['nullable', Rule::exists('cms_media', 'id')],
            'status' => ['required', Rule::in(['active', 'suspended', 'closed'])],
        ];
    }
}
