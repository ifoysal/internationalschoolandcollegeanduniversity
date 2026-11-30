<?php

namespace App\Http\Requests\Auth;

use App\Support\Settings;
use Illuminate\Foundation\Http\FormRequest;

class ChangePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'confirmed', Settings::passwordRule($this->user()?->institution_id)],
        ];
    }
}
