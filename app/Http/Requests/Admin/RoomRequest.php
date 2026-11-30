<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $campus = $this->route('campus');

        return [
            'building_id' => [
                'required',
                Rule::exists('buildings', 'id')->where('campus_id', $campus?->id),
            ],
            'floor_no' => ['nullable', 'integer', 'min:0', 'max:200'],
            'room_no' => ['required', 'string', 'max:30'],
            'type' => ['required', Rule::in(['classroom', 'lab', 'hall', 'office', 'other'])],
            'capacity' => ['nullable', 'integer', 'min:0', 'max:10000'],
        ];
    }
}
