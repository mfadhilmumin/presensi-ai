<?php

namespace App\Http\Requests\Api\V1\Attendance;

use App\Http\Requests\Api\V1\ApiFormRequest;
use Illuminate\Support\Str;

class AdminEnrollFaceRequest extends ApiFormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * Accepts face_image as either:
     * - A data URL: data:image/(jpeg|png|jpg|webp|gif);base64,...
     * - A raw base64-encoded string
     */
    public function rules(): array
    {
        $maxChars = (int) config('ai.image_size_limit', 50000) * 4 / 3;

        return [
            'face_image' => [
                'required',
                'string',
                'max:' . $maxChars,
                function ($attribute, $value, $fail) {
                    if (! $this->isValidBase64Image($value)) {
                        $fail('The face image must be a valid base64-encoded image with a recognized format (jpeg, png, jpg, webp, gif).');
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'face_image.required' => 'Face image is required.',
            'face_image.string' => 'Face image must be a base64-encoded string.',
            'face_image.max' => 'Face image must not exceed the maximum allowed size.',
        ];
    }

    /**
     * Determine if the given value is a valid base64-encoded image.
     *
     * Accepts both data-URL format (data:image/*;base64,...) and raw base64.
     */
    protected function isValidBase64Image(string $value): bool
    {
        // Check data URL format: data:image/(jpeg|png|jpg|webp|gif);base64,<data>
        if (preg_match('/^data:image\/(jpeg|png|jpg|webp|gif);base64,(.*)$/i', $value)) {
            return true;
        }

        // Check raw base64 — must be decodable
        $decoded = base64_decode($value, true);

        return $decoded !== false && $decoded !== '';
    }
}
