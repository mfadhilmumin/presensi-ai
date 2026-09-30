<?php

namespace App\Http\Requests\Api\V1\Auth;

use App\Http\Requests\Api\V1\ApiFormRequest;
use Illuminate\Validation\Rules\Password;

class LoginRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'identifier' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', Password::min(8)],
            'device_name' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'identifier.required' => 'Identifier (email or NIS) is required.',
            'identifier.string' => 'Identifier must be a string.',
            'identifier.max' => 'Identifier must not exceed 255 characters.',
            'password.required' => 'Password is required.',
            'password.string' => 'Password must be a string.',
            'password.min' => 'Password must be at least 8 characters.',
            'device_name.string' => 'Device name must be a string.',
            'device_name.max' => 'Device name must not exceed 255 characters.',
        ];
    }
}