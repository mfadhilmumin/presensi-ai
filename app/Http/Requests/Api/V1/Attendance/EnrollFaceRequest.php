<?php

namespace App\Http\Requests\Api\V1\Attendance;

use App\Http\Requests\Api\V1\ApiFormRequest;

class EnrollFaceRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'face_image' => [
                'required',
                'string',
                'max:' . (config('ai.image_size_limit', 50000) * 4 / 3),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'face_image.required' => 'Face image is required.',
            'face_image.string' => 'Face image must be a string.',
            'face_image.max' => 'Face image must not exceed the maximum allowed size.',
        ];
    }
}
